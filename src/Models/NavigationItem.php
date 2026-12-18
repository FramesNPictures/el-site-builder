<?php

namespace Fnp\ElSiteBuilder\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $menu
 * @property string $label
 * @property string $url
 * @property ?string $page_path
 * @property ?string $description
 * @property bool $external
 */
class NavigationItem extends SiteModel
{
    protected $table = 'navigation';

    protected function casts(): array
    {
        return ['external' => 'boolean'];
    }

    public function children(): HasMany
    {
        return $this->hasMany(NavigationItem::class, 'parent_id')->orderBy('position');
    }

    /** The current page is this item, or below it. */
    public function isActive(?string $currentPath): bool
    {
        if ($currentPath === null || $this->page_path === null) {
            return false;
        }

        return $this->page_path === $currentPath
            || ($this->page_path !== '' && str_starts_with($currentPath, $this->page_path.'/'))
            || $this->children->contains(fn (NavigationItem $child) => $child->isActive($currentPath));
    }
}
