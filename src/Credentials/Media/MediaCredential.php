<?php

namespace Henrotaym\LaravelTrustupMediaIo\Credentials\Media;

use Deegitalbe\ServerAuthorization\Credential\AuthorizedServerCredential;
use Henrotaym\LaravelApiClient\Contracts\RequestContract;
use Henrotaym\LaravelTrustupMediaIo\Facades\Package;
use Override;

class MediaCredential extends AuthorizedServerCredential
{
    #[Override]
    public function prepare(RequestContract &$request)
    {
        parent::prepare($request);
        $request->setBaseUrl(Package::getConfig('media_url').'/api/media');
    }
}
