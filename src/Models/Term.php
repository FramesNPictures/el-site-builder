<?php

namespace Fnp\ElSiteBuilder\Models;

/**
 * @property string $taxonomy
 * @property string $slug
 * @property string $name
 * @property string $page_path
 */
class Term extends SiteModel
{
    public $incrementing = false;

    public function url(): string
    {
        return url('/'.$this->taxonomy.'/'.$this->slug);
    }
}
