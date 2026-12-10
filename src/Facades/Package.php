<?php

namespace Henrotaym\LaravelTrustupMediaIo\Facades;

use Henrotaym\LaravelPackageVersioning\Facades\Abstracts\VersionablePackageFacade;
use Henrotaym\LaravelTrustupMediaIo\Package as Underlying;

class Package extends VersionablePackageFacade
{
    public static function getPackageClass(): string
    {
        return Underlying::class;
    }
}
