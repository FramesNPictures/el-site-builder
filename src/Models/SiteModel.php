<?php

namespace Fnp\ElSiteBuilder\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only models of the compiled site (.site.sqlite). */
abstract class SiteModel extends Model
{
    protected $connection = 'site';

    public $timestamps = false;

    protected $guarded = [];
}
