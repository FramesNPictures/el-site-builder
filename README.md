# el-site-builder

**Build Laravel + Livewire websites from folders of Markdown and YAML.**

`framesnpictures/el-site-builder` is a complete Laravel 13 application (Livewire 4, Tailwind 4, Alpine) packaged
as a library. A site project holds only its content and theme in `sites/`. `php artisan site:build` compiles
that content into one read-only SQLite file, `.site.sqlite`, and every request is served from it. The
same project deploys to AWS Lambda (Bref) or to a server with Laravel Forge.

```
my-site/
├── sites/
│   ├── site.yaml          name, menus, redirects, taxonomies, contact
│   ├── content/           pages (*.md), data items (*.yaml), images and files
│   ├── views/             layouts, item templates and overrides of the default views (Blade)
│   ├── css/  js/          Vite entries (Tailwind 4, Alpine through Livewire)
│   ├── app/               optional PHP: namespace Site\ (Livewire components, controllers, providers, commands)
│   └── routes/            optional: web.php, console.php
├── public/index.php, artisan   one line each: SiteApplication::create(…)
├── vite.config.js, serverless.yml
└── .site.sqlite           the compiled site (gitignored)
```

There is no `bootstrap/`, `database/` or `storage/`: compiled views, logs, the file cache and the bootstrap cache
live in the system temp directory, one folder per project (`SiteApplication::runtimePath()`), unless
`LARAVEL_STORAGE_PATH` is set. They are rebuilt when the temp directory is cleared.

## Quick start

```bash
mkdir my-site && cd my-site
composer require framesnpictures/el-site-builder
vendor/bin/site init --name="My Site" --install   # structure, home page, .env, composer scripts, first build
composer dev        # php artisan serve + site:watch + vite (or `composer watch` behind lerd/valet)
```

`vendor/bin/site init [directory]` creates the whole project: `artisan`, `public/`,
`vite.config.js`, `serverless.yml`, `.env` with a new `APP_KEY`, and `sites/` with
`site.yaml`, a home page (`content/index.md` with its `views/layouts/home.blade.php`), an about page, a footer
block, CSS/JS entries and empty `app/` folders. It adds the `Site\` namespace and `build`/`dev`/`watch`
scripts to `composer.json` (creating it if needed). Existing files and content are kept unless `--force`.

| Option | |
|---|---|
| `--name`, `--description`, `--url` | written into `sites/site.yaml`, the home page and `.env` |
| `--path=/abs/path/to/el-site-builder` | require the package from a local folder (symlinked), for development |
| `--install` | then `composer install`, `npm install`, `site:build`, `npm run build` |
| `--force` | overwrite existing files and the starter content |

`../el-site-builder-test` is a complete sample site that uses every feature.

## Content

| File | Becomes |
|---|---|
| `index.md` | `/` |
| `about.md` | `/about` |
| `news/index.md` | `/news` (the folder's page) |
| `news/2026-03-01-launch.md` | `/news/launch`, dated 2026-03-01 |
| `02-services/` · `03-design.md` | `/services` · `/design`, ordered 2 and 3 among their siblings |
| `team/jane.yaml` | a data item (fields only), listed by collections; a page only with `route: true` |
| `_footer.md`, `docs/_sidebar.md` | blocks `footer`, `docs/sidebar`: `<x-site.block key="footer" />` |
| `news/_folder.yaml` | defaults (layout, template, any field) for everything below `news/` |
| `team/_schema.yaml` | required fields and types for everything below `team/` |
| `photo.jpg.yaml` | alt text, caption and other data of `photo.jpg` |
| anything else | media: copied to `public/media/{hash}/`, images resized for `srcset` |

### Front matter

```yaml
---
title: Harbour Library           # default: from the file name
subtitle: …
description: …                   # meta description, cards, feeds
excerpt: …
date: 2026-03-01                 # or from the file name; dated pages use the `article` layout
updated: 2026-04-02
publish_at: 2026-05-01 09:00     # scheduled: appears by itself, no rebuild needed
draft: true                      # left out unless site:build --drafts (site:watch includes drafts)
layout: project                  # sites/views/layouts/project.blade.php (default: page / article)
template: card                   # item template when listed: sites/views/items/card.blade.php
image: cover.jpg                 # relative to the file; Open Graph image too
tags: [Reuse, Timber]            # taxonomies of site.yaml → /tags/reuse
order: 3                         # among siblings (or a 03- prefix)
slug: other-name
menu: [header, footer]           # add the page to menus (menu_order sorts)
redirect_from: [/old-url]
redirect_to: /elsewhere          # this page is a redirect
route: false                     # not a page of its own (still listed)
sitemap: false
search: false
feed: true                       # Atom feed of the dated pages below: /{path}/feed.xml
toc: true                        # table of contents beside the page (page layout)
anything_else: …                 # kept as data: $page->anything_else, $page->meta('a.b')
---
```

Markdown is GitHub-flavoured, with footnotes, definition lists, `{.class #id}` attributes, smart punctuation,
heading ids and highlighted code. Links to other files (`[Team](../team/index.md)`, with or without order
prefixes) become their URLs, and images become responsive `<img srcset>`.

### Checks

`site:build` stops, naming the file, and leaves the live database unchanged on: invalid YAML, a link or image
to a missing file, an unknown layout, template or embed, a duplicate URL, a menu entry for a missing page, a
field that breaks `_schema.yaml`. Absolute links that match no page are warnings (`--strict` makes them errors).

```yaml
# _schema.yaml
fields:
  client: { type: string, required: true }
  year: { type: integer, required: true }
  status: { enum: [completed, on-site, design] }
```

Types: `string`, `number`, `integer`, `bool`, `date`, `list`, `map`, `url`.

## Embedded components

A Livewire tag on a line of its own, in any page or block:

```markdown
<livewire:collection path="news" sort="-date" :limit="3" template="card" />
<livewire:collection path="work" template="project" columns="2" :paginate="12" filter />
<livewire:collection path="products" :where='{"category": "tools"}' sort="meta.price" />
<livewire:search placeholder="Search the site" />
<livewire:contact-form subject="Website enquiry" />
<livewire:gallery folder="work/bridge/photos" columns="3" />
<livewire:tag-cloud path="news" />
```

`attr="text"` is a string, `:attr="json"` (or `:attr='json'`) is decoded JSON, a bare `attr` is `true`.

| Component | Does |
|---|---|
| `collection` | entries under `path` (default: the current page): `deep`, `sort` (`-date`, `title`, `order`, `meta.field`), `limit`, `paginate`, `template`, `columns`, `tag`, `where`, `filter` (tag buttons), `title`, `empty` |
| `search` | full-text search (SQLite FTS5, stemmed, ranked, highlighted) |
| `contact-form` | validated, rate-limited, honeypot; mails `contact.to`; dispatches `ContactFormSubmitted` |
| `gallery` | images of a folder with a keyboard lightbox; captions from sidecar YAML |
| `tag-cloud` | terms with counts, linking to `/{taxonomy}/{term}` |

Only allow-listed components can be embedded: the ones above (config `site.embeds`) and the project's
classes in `sites/app/Livewire/Embeds` (`Site\Livewire\Embeds\FeeCalculator` → `<livewire:fee-calculator />`).

## Views

Views in `sites/views` win over the package's, by name. Layouts are `layouts/{name}`, item templates
`items/{name}` (`$entry`), and the parts of every page are anonymous components you can override one by one:

`<x-site.shell>` (document), `site.header`, `site.footer`, `site.menu`, `site.seo` (title, description, canonical,
Open Graph, JSON-LD, feeds), `site.body` (markdown + embeds), `site.block`, `site.image` (srcset), `site.toc`,
`site.breadcrumbs`, `site.page-header`, `site.tags`, `site.theme-toggle`. Errors: `errors/404`.

Package defaults: layouts `page`, `article` (date, reading time, tags, previous/next), `listing` (a folder's
entries, from `list:` in front matter), `taxonomy`; templates `card`, `row`, `link`.
`php artisan vendor:publish --tag=site-views` copies them all into `sites/views`.

In every view, `$site` (also `site()`) reads the compiled site:

```php
$site->name(); $site->setting('contact.to'); $site->menu('header');
$site->page('about'); $site->collection('news', sort: '-date', limit: 3); $site->asset($page->image);
```

`$page` is `Fnp\ElSiteBuilder\Models\Page`: `title`, `date`, `body_html`, `toc`, `tags`, front matter as attributes,
`url()`, `children`, `parent`, `ancestors()`, `sibling(±1)`, `summary()`, and the scopes `published()`,
`under($path, $deep)`, `sortBy()`, `tagged()`.

## Project code

- `sites/app` is the app path, namespace `Site\` (added to composer.json by `site init`): Livewire components
  (`make:livewire` writes there), controllers, `Providers/*` (registered automatically), `Console/Commands`.
- `sites/routes/web.php` and `console.php` load before the site's catch-all page route.
- Pages are **stateless** (no session, no CSRF cookie) so a CDN can cache them; Livewire still signs its state
  with `APP_KEY`. If your own routes need sessions: `SiteApplication::configure(…, stateless: false)`.
- Responses get `Cache-Control: public` (config `site.cache`) and an ETag from the build id, except locally.

## Commands

| Command | |
|---|---|
| `site:build` | compile; `--drafts`, `--check` (validate only), `--strict` |
| `site:watch` | rebuild on every change (with drafts); Vite reloads the browser after each build |
| `site:new news "Title"` | new page (dated in news/blog/journal folders); `--dated`, `--draft` |
| `site:export --url=https://…` | static HTML of every page, feed, sitemap and media into `build/static` (no interactivity) |

Also generated: `/sitemap.xml`, `/robots.txt` (blocks crawlers outside production), feeds, `/up`.

## Deploying

**AWS Lambda** (`serverless.yml`: Bref FPM + console functions, Lift website construct with `/build` and
`/media` on S3/CloudFront, the read-only `.site.sqlite` in the package; storage goes to `/tmp`), with `APP_KEY` set:

```bash
composer install --no-dev --classmap-authoritative --no-interaction
npm ci && npm run build
php artisan site:build --strict && php artisan view:clear && php artisan config:clear
npx serverless deploy --stage <stage>
composer install --no-interaction   # dev dependencies back
```

**Laravel Forge**: the site's deploy script:

```bash
cd $FORGE_SITE_PATH
git pull origin $FORGE_SITE_BRANCH
$FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci && npm run build
$FORGE_PHP artisan site:build --strict
$FORGE_PHP artisan optimize
( flock -w 10 9 || exit 1; sudo -S service $FORGE_PHP_FPM reload ) 9>/tmp/fpmlock
```

Logs go to the temp directory too: set `LOG_CHANNEL=stderr` or `LARAVEL_STORAGE_PATH` to keep them elsewhere.

## Configuration

`config/site.php` (publish with `--tag=site-config`): paths, database file, media path/URL (e.g. a CDN), image
widths/format/quality, Vite entries, cache headers, embeds, contact recipient.

## Development

```bash
composer install
vendor/bin/phpunit        # boots a copy of tests/Fixtures/project
vendor/bin/pint
```
