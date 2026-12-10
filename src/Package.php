<?php

namespace Henrotaym\LaravelTrustupMediaIo;

use Henrotaym\LaravelPackageVersioning\Services\Versioning\VersionablePackage;
use Henrotaym\LaravelTrustupMediaIo\Contracts\PackageContract;

class Package extends VersionablePackage implements PackageContract
{
    public static function prefix(): string
    {
        return 'laravel_trustup_media_io';
    }
}
