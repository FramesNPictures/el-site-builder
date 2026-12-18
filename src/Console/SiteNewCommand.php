<?php

namespace Fnp\ElSiteBuilder\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** php artisan site:new news "Our new office" → sites/content/news/2026-12-18-our-new-office.md */
class SiteNewCommand extends Command
{
    protected $signature = 'site:new {folder : Folder under sites/content, e.g. news} {title : The title} {--dated : Prefix the file with today\'s date} {--draft}';

    protected $description = 'Create a new page';

    public function handle(): int
    {
        $folder = trim($this->argument('folder'), '/');
        $title = $this->argument('title');
        $directory = base_path(config('site.paths.content')).($folder === '' ? '' : '/'.$folder);
        $dated = $this->option('dated') || preg_match('/(news|blog|journal|posts?|articles?|updates)$/', $folder);
        $file = $directory.'/'.($dated ? now()->toDateString().'-' : '').Str::slug($title).'.md';

        if (is_file($file)) {
            $this->components->error('Already exists: '.str_replace(base_path().'/', '', $file));

            return self::FAILURE;
        }

        File::ensureDirectoryExists($directory);
        File::put($file, "---\ntitle: ".json_encode($title, JSON_UNESCAPED_UNICODE)."\ndescription: ''\n".($this->option('draft') ? "draft: true\n" : '')."---\n\nWrite here.\n");

        $this->components->info('Created '.str_replace(base_path().'/', '', $file));

        return self::SUCCESS;
    }
}
