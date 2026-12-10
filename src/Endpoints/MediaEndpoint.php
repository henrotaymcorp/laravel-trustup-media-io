<?php

namespace Henrotaym\LaravelTrustupMediaIo\Endpoints;

use Henrotaym\LaravelApiClient\Contracts\ClientContract;
use Henrotaym\LaravelApiClient\Contracts\RequestContract;
use Henrotaym\LaravelTrustupMediaIo\Contracts\Endpoints\MediaEndpointContract;
use Henrotaym\LaravelTrustupMediaIo\Contracts\Responses\Media\DestroyMediaResponseContract;
use Henrotaym\LaravelTrustupMediaIo\Contracts\Responses\Media\GetMediaResponseContract;
use Henrotaym\LaravelTrustupMediaIo\Contracts\Responses\Media\StoreMediaResponseContract;
use Henrotaym\LaravelTrustupMediaIo\Facades\Package;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\_Private\MediaRequestContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\DestroyMediaRequestContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\GetMediaRequestContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\StoreMediaRequestContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Transformers\Requests\Media\DestroyMediaRequestTransformerContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Transformers\Requests\Media\GetMediaRequestTransformerContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Transformers\Requests\Media\StoreMediaRequestTransformerContract;

class MediaEndpoint implements MediaEndpointContract
{
    public function __construct(protected ClientContract $client, protected GetMediaRequestTransformerContract $getRequestTransformer, protected StoreMediaRequestTransformerContract $storeRequestTransformer, protected DestroyMediaRequestTransformerContract $destroyRequestTransformer) {}

    public function store(StoreMediaRequestContract $request): StoreMediaResponseContract
    {
        $this->prepareMediaRequest($request);

        /** @var RequestContract */
        $clientRequest = app()->make(RequestContract::class);

        $clientRequest->setVerb('POST')
            ->setUrl('/')
            ->setIsMultipart(true)
            ->setTimeout((int) Package::getConfig('upload_timeout'))
            ->addData($this->storeRequestTransformer->toArray($request));

        /** @var StoreMediaResponseContract */
        $response = app()->make(StoreMediaResponseContract::class);
        $apiResponse = $this->client->try($clientRequest, 'Could not store media.');

        if ($apiResponse->failed()) {
            report($apiResponse->error());
        }

        return $response->setResponse($apiResponse);
    }

    public function get(GetMediaRequestContract $request): GetMediaResponseContract
    {
        return $this->retrieveMedia($request, 'GET', '/', 'Could not get media.');
    }

    public function search(GetMediaRequestContract $request): GetMediaResponseContract
    {
        return $this->retrieveMedia($request, 'POST', '/search', 'Could not search media.');
    }

    protected function retrieveMedia(GetMediaRequestContract $request, string $verb, string $url, string $errorMessage): GetMediaResponseContract
    {
        $this->prepareMediaRequest($request);

        /** @var RequestContract */
        $clientRequest = app()->make(RequestContract::class);
        $clientRequest->setVerb($verb)
            ->setUrl($url)
            ->setTimeout((int) Package::getConfig('read_timeout'));

        $attributes = $this->getRequestTransformer->toArray($request);
        $verb === 'GET'
            ? $clientRequest->addQuery($attributes)
            : $clientRequest->addData($attributes);

        /** @var GetMediaResponseContract */
        $response = app()->make(GetMediaResponseContract::class);
        $apiResponse = $this->client->try($clientRequest, $errorMessage);

        if ($apiResponse->failed()) {
            report($apiResponse->error());
        }

        return $response->setResponse($apiResponse);
    }

    protected function prepareMediaRequest(MediaRequestContract &$request)
    {
        if ($request->hasAppKey()
            || $request->isExplicitelyNotHavingAppKey()
        ) {
            return;
        }

        $request->setAppKey(Package::getConfig('app_key'));
    }

    public function destroy(DestroyMediaRequestContract $request): DestroyMediaResponseContract
    {
        $this->prepareMediaRequest($request);

        /** @var RequestContract */
        $clientRequest = app()->make(RequestContract::class);

        $clientRequest->setVerb('DELETE')
            ->setUrl('/')
            ->addQuery($this->destroyRequestTransformer->toArray($request));

        /** @var DestroyMediaResponseContract */
        $response = app()->make(DestroyMediaResponseContract::class);
        $apiResponse = $this->client->try($clientRequest, 'Could not destroy media.');

        if ($apiResponse->failed()) {
            report($apiResponse->error());
        }

        return $response->setResponse($apiResponse);
    }
}
