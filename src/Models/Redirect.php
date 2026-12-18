<?php

namespace Fnp\ElSiteBuilder\Models;

/**
 * @property string $from
 * @property string $to
 * @property int $status
 */
class Redirect extends SiteModel
{
    protected $primaryKey = 'from';

    protected $keyType = 'string';

    public $incrementing = false;
}
