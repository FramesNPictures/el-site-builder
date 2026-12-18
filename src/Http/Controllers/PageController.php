<?php

namespace Fnp\ElSiteBuilder\Http\Controllers;

use Fnp\ElSiteBuilder\Models\Page;
use Fnp\ElSiteBuilder\Models\Redirect;
use Fnp\ElSiteBuilder\Models\Term;
use Fnp\ElSiteBuilder\Site;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PageController
{
    public function __invoke(Request $request, Site $site, ?string $path = null): Response
    {
        if (! $site->isBuilt()) {
            abort(503, 'The site has not been built yet: run php artisan site:build');
        }

        $path = trim((string) $path, '/');

        if ($path !== '' && $request->getPathInfo() !== '/'.$path) {
            return redirect('/'.$path, 301);
        }

        $page = Page::query()->published()->routable()->where('path', $path)->first();

        if ($page !== null) {
            if ($page->redirect_to !== null) {
                return redirect($page->redirect_to, 301);
            }

            return response()->view('layouts.'.$page->layout, ['page' => $page]);
        }

        $redirect = Redirect::query()->find('/'.$path);

        if ($redirect !== null) {
            return redirect($redirect->to, $redirect->status);
        }

        return $this->taxonomy($site, $path) ?? abort(404);
    }

    /** /tags/{slug}: every page with that term (taxonomies of sites/site.yaml). */
    private function taxonomy(Site $site, string $path): ?Response
    {
        if (! preg_match('#^([a-z0-9_-]+)/([a-z0-9-]+)$#', $path, $m) || ! in_array($m[1], (array) $site->setting('taxonomies', []), true)) {
            return null;
        }

        $term = Term::query()->where('taxonomy', $m[1])->where('slug', $m[2])->first();

        if ($term === null) {
            return null;
        }

        $pages = Page::query()->published()->routable()->tagged($term->slug, $term->taxonomy)
            ->orderByDesc('date')->orderBy('title')->get();

        return response()->view('layouts.taxonomy', ['term' => $term, 'pages' => $pages, 'page' => null]);
    }
}
