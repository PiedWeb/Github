<?php

namespace PiedWeb\Github;

use rOpenDev\curl\CurlRequest;
use simple_html_dom;

/** @psalm-api */
class ExtractRepoMetaData
{
    /** @var simple_html_dom|null */
    private $dom;

    /** @var array|null */
    private $sidebarAbout;

    private $url;

    /** @var int|string */
    private $name;

    /** @param int|string $name */
    public function __construct(string $url, $name = 0)
    {
        $this->url = $url;
        $this->name = $name;
    }

    private function getDom(): simple_html_dom
    {
        return $this->dom ?? ($this->dom = new simple_html_dom($this->fetchHtml()));
    }

    /** @throws \RuntimeException */
    protected function fetchHtml(): string
    {
        $request = new CurlRequest($this->url);
        $request->setDefaultGetOptions()->setReturnHeader()->setDestkopUserAgent()->setEncodingGzip();
        $output = $request->execute();

        if ($request->hasError() || ! is_string($output)) {
            throw new \RuntimeException('Could not fetch '.$this->url);
        }

        return $output;
    }

    private function getSidebarAbout(): array
    {
        if (null === $this->sidebarAbout) {
            $script = $this->getDom()->find('script[data-target="react-app.embeddedData"]', 0);
            $data = $script ? json_decode($script->innertext, true) : null;
            $about = $data['payload']['sidebarAbout']
                ?? $data['payload']['codeViewRepoRoute']['overview']['sidebarAboutData']
                ?? [];
            $this->sidebarAbout = is_array($about) ? $about : [];
        }

        return $this->sidebarAbout;
    }

    /**
     * @return string (empty if no description found)
     */
    public function getDescription(): string
    {
        $description = $this->getSidebarAbout()['description'] ?? null;
        if (is_string($description)) {
            return $description;
        }

        $findDescription = $this->getDom()->find('p.f4', 0);

        return $findDescription ? $findDescription->plaintext : '';
    }

    /**
     * @return string or null
     */
    public function getStars(): ?string
    {
        $stars = $this->getSidebarAbout()['stargazerCount'] ?? null;
        if (is_int($stars)) {
            return (string) $stars;
        }

        $findStars = $this->getDom()->find('[href="'.rtrim($this->getRepo(), '/').'/stargazers"]', 0);

        return $findStars ? trim($findStars->plaintext) : null;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return is_int($this->name)
            ? (preg_replace('@https://github.com/[^/]+/@si', '', $this->url) ?? $this->url)
            : $this->name;
    }

    /**
     * @return string
     */
    public function getRepo(): string
    {
        return str_replace('https://github.com', '', $this->url);
    }

    /**
     * @return string
     */
    public function getUrl(): string
    {
        return $this->url;
    }
}
