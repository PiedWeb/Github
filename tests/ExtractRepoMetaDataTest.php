<?php

declare(strict_types=1);

namespace PiedWeb\Github\Test;

use PHPUnit\Framework\TestCase;
use PiedWeb\Github\ExtractRepoMetaData;

final class ExtractRepoMetaDataTest extends TestCase
{
    /** @dataProvider repositoryPages */
    public function testRepositoryMetadata(string $html, ?string $stars, string $description): void
    {
        $repository = $this->getMockBuilder(ExtractRepoMetaData::class)
            ->setConstructorArgs(['https://github.com/PiedWeb/CMS'])
            ->onlyMethods(['fetchHtml'])
            ->getMock();
        $repository->expects(self::once())->method('fetchHtml')->willReturn($html);

        self::assertSame('CMS', $repository->getName());
        self::assertSame($stars, $repository->getStars());
        self::assertSame($description, $repository->getDescription());
    }

    public function repositoryPages(): array
    {
        $script = '<script type="application/json" data-target="react-app.embeddedData">';

        return [
            'repository sidebar' => [
                $script.'{"payload":{"sidebarAbout":{"description":"Content & design","stargazerCount":0}}}</script>',
                '0',
                'Content & design',
            ],
            'embedded repository overview' => [
                $script.'{"payload":{"codeViewRepoRoute":{"overview":{"sidebarAboutData":'
                    .'{"description":"An example repository","stargazerCount":7}}}}}</script>',
                '7',
                'An example repository',
            ],
            'legacy markup' => [
                $script.'unavailable</script><p class="f4">An older page</p><a href="/PiedWeb/CMS/stargazers"> 5 </a>',
                '5',
                'An older page',
            ],
            'metadata missing' => ['<main>Repository</main>', null, ''],
        ];
    }
}
