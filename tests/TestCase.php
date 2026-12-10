<?php

namespace Henrotaym\LaravelTrustupMediaIo\Tests;

use Deegitalbe\ServerAuthorization\Providers\ServerAuthorizationServiceProvider;
use Henrotaym\LaravelApiClient\Providers\ClientServiceProvider;
use Henrotaym\LaravelPackageVersioning\Testing\VersionablePackageTestCase;
use Henrotaym\LaravelTrustupMediaIo\Package;
use Henrotaym\LaravelTrustupMediaIo\Providers\LaravelTrustupMediaIoServiceProvider;
use Henrotaym\LaravelTrustupMediaIoCommon\Providers\LaravelTrustupMediaIoCommonServiceProvider;

class TestCase extends VersionablePackageTestCase
{
    public static function getPackageClass(): string
    {
        return Package::class;
    }

    public function getServiceProviders(): array
    {
        return [
            ServerAuthorizationServiceProvider::class,
            ClientServiceProvider::class,
            LaravelTrustupMediaIoCommonServiceProvider::class,
            LaravelTrustupMediaIoServiceProvider::class,
        ];
    }
}
