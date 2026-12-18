<?php

namespace Fnp\ElSiteBuilder\Compiler;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;

/**
 * The tables of the compiled site. The database is rebuilt from scratch on every build, so there are no
 * migrations: bump FORMAT when this changes.
 */
final class SiteSchema
{
    public const FORMAT = 1;

    public static function create(Connection $db): void
    {
        $schema = $db->getSchemaBuilder();

        $schema->create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->string('parent_path')->nullable()->index();
            $table->string('source');
            $table->string('type');
            $table->string('layout');
            $table->string('template')->nullable();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $table->text('excerpt')->nullable();
            $table->date('date')->nullable()->index();
            $table->date('updated')->nullable();
            $table->dateTime('publish_at')->nullable();
            $table->string('image')->nullable();
            $table->longText('body_html');
            $table->longText('body_text');
            $table->json('toc');
            $table->json('embeds');
            $table->json('tags');
            $table->json('meta');
            $table->integer('sort_order')->default(0);
            $table->boolean('draft')->default(false);
            $table->boolean('routable')->default(true);
            $table->boolean('in_sitemap')->default(true);
            $table->boolean('has_feed')->default(false);
            $table->string('redirect_to')->nullable();
        });

        $schema->create('blocks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('source');
            $table->longText('html');
            $table->json('embeds');
            $table->json('meta');
        });

        $schema->create('assets', function (Blueprint $table) {
            $table->string('source')->primary();
            $table->string('directory')->index();
            $table->string('hash');
            $table->string('url');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('variants');
            $table->json('meta');
        });

        $schema->create('navigation', function (Blueprint $table) {
            $table->id();
            $table->string('menu')->index();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->integer('position');
            $table->string('label');
            $table->string('url');
            $table->string('page_path')->nullable();
            $table->text('description')->nullable();
            $table->boolean('external')->default(false);
        });

        $schema->create('redirects', function (Blueprint $table) {
            $table->string('from')->primary();
            $table->string('to');
            $table->unsignedSmallInteger('status')->default(301);
        });

        $schema->create('terms', function (Blueprint $table) {
            $table->string('taxonomy');
            $table->string('slug');
            $table->string('name');
            $table->string('page_path')->index();
            $table->primary(['taxonomy', 'slug', 'page_path']);
        });

        $schema->create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value');
        });

        // Full-text search over every published page (SQLite FTS5, porter stemming)
        $db->statement("CREATE VIRTUAL TABLE search USING fts5(path UNINDEXED, title, body, tokenize = 'porter unicode61')");
    }
}
