<?php

namespace Fnp\ElSiteBuilder\Livewire\Embeds;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Full-text search over the site (SQLite FTS5, built by site:build):
 *
 *     <livewire:search />
 *     <livewire:search :limit="20" placeholder="Search the docs" />
 */
class Search extends Component
{
    #[Url(as: 'q', except: '')]
    public string $query = '';

    #[Locked]
    public int $limit = 10;

    #[Locked]
    public string $placeholder = 'Search…';

    public function render(): View
    {
        return view('livewire.site.search', ['results' => self::search($this->query, $this->limit)]);
    }

    /** @return list<object{path: string, title: string, snippet: string}> */
    public static function search(string $query, int $limit = 10): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($query), $m);
        $terms = array_slice(array_filter($m[0], fn ($t) => mb_strlen($t) > 1 || ctype_digit($t)), 0, 8);

        if ($terms === []) {
            return [];
        }

        $match = implode(' ', array_map(fn ($t) => '"'.$t.'"*', $terms));

        return DB::connection('site')->select(
            "SELECT search.path, search.title, snippet(search, 2, '<mark>', '</mark>', '…', 24) AS snippet
             FROM search JOIN pages ON pages.path = search.path
             WHERE search MATCH ? AND pages.draft = 0 AND (pages.publish_at IS NULL OR pages.publish_at <= ?)
             ORDER BY bm25(search, 0, 8.0, 1.0) LIMIT ?",
            ["{title body}: {$match}", now()->toDateTimeString(), $limit],
        );
    }
}
