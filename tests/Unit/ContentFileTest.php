<?php

namespace Fnp\ElSiteBuilder\Tests\Unit;

use Fnp\ElSiteBuilder\Compiler\InvalidContentException;
use Fnp\ElSiteBuilder\Content\ContentFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ContentFileTest extends TestCase
{
    public static function paths(): array
    {
        return [
            'home' => ['index.md', '', null],
            'page' => ['about.md', 'about', ''],
            'folder index' => ['news/index.md', 'news', ''],
            'dated' => ['news/2026-03-01-launch.md', 'news/launch', 'news'],
            'ordered folder and file' => ['02-services/03-design.md', 'services/design', 'services'],
            'yaml item' => ['team/jane.yaml', 'team/jane', 'team'],
        ];
    }

    #[DataProvider('paths')]
    public function test_paths(string $source, string $path, ?string $parent): void
    {
        $file = ContentFile::parse($source, str_ends_with($source, '.yaml') ? 'title: X' : "---\ntitle: X\n---\n");

        $this->assertSame($path, $file->path);
        $this->assertSame($parent, $file->parentPath());
    }

    public function test_dates_and_order_come_from_file_names(): void
    {
        $this->assertSame('2026-03-01', ContentFile::parse('news/2026-03-01-launch.md', '')->date()->toDateString());
        $this->assertSame(3, ContentFile::parse('docs/03-setup.md', '')->order());
        $this->assertSame(2, ContentFile::parse('02-services/index.md', '')->order());
        $this->assertSame(9, ContentFile::parse('docs/03-setup.md', "---\norder: 9\n---\n")->order());
    }

    public function test_front_matter_slug_and_meta(): void
    {
        $file = ContentFile::parse('about.md', "---\ntitle: About\nslug: who-we-are\nhero:\n  title: Hi\n---\nBody");

        $this->assertSame('who-we-are', $file->path);
        $this->assertSame(['hero' => ['title' => 'Hi']], $file->meta());
        $this->assertSame('Body', $file->body);
    }

    public function test_blocks_and_folder_files(): void
    {
        $this->assertSame(ContentFile::TYPE_BLOCK, ContentFile::parse('01-docs/_sidebar.md', '')->type);
        $this->assertSame('docs/sidebar', ContentFile::parse('01-docs/_sidebar.md', '')->path);
        $this->assertSame(ContentFile::TYPE_FOLDER, ContentFile::parse('news/_folder.yaml', 'layout: article')->type);
    }

    public function test_yaml_dates_are_strings(): void
    {
        $file = ContentFile::parse('event.md', "---\nstarts: 2026-05-01\n---\n");

        $this->assertSame('2026-05-01', $file->meta()['starts']);
    }

    public function test_invalid_yaml_names_the_file(): void
    {
        $this->expectException(InvalidContentException::class);
        $this->expectExceptionMessage('news/bad.md: invalid YAML');

        ContentFile::parse('news/bad.md', "---\ntitle: a: b\n---\n");
    }
}
