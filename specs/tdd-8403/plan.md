# Plan : Media calls stop waiting on an unreachable media server

## Summary

`MediaEndpoint` sets a time limit on each request it builds: the read limit for `get()` and `search()` (through `retrieveMedia()`), the upload limit for `store()`, nothing for `destroy()`. Both limits come from this package's config, fed by two env variables with defaults 3 and 10 seconds. A call that hits its limit goes through the existing `client->try()`, `report()`, failed-response path. Released as a minor version.

## Approach

Approach A (Minimalism), decided as D7. The endpoint method is the only place where read, search and upload are known without inference (search and upload are both `POST`), and the limit still applies when a consumer replaces the package's `MediaCredential`, as worksite-api does today. Rejected: B, inferring the kind from verb and path in `MediaCredential` (hidden coupling to route shapes, lost when the credential is replaced); C, a container-bound limits contract without env variables (reopens D4).

Spec: `/home/mathieu-henrotay/code/trustup/trustup-codebase/specs/tdd-8403/product.md`. Decisions D1 to D8: `/home/mathieu-henrotay/code/trustup/trustup-codebase/specs/tdd-8403/decisions.md`.

## Existing code reused

-   `src/config/config.php`: env-backed package config, read through `Package::getConfig()` (same mechanism as `media_url`, `app_key`)
-   `vendor/henrotaym/laravel-api-client/src/Request.php`: `setTimeout(int $durationInSeconds)`; `Client` applies `Http::timeout()` only when `hasTimeout()`, so a request without a limit keeps Laravel's 30 s default and a limit of 0 means no limit
-   `src/Endpoints/MediaEndpoint.php`: `client->try()` catches the connection exception raised by an expired limit and returns a failed `TryResponse`; the endpoint already reports it and wraps it in a failed response
-   `.changeset/` + `.github/workflows/github-release.yml`: a minor changeset bumps `package.json` and tags the release

## File structure

-   `src/config/config.php` (modified): adds `read_timeout` and `upload_timeout`, `(int)` cast env values, defaults 3 and 10. Pattern: package config
-   `src/Endpoints/MediaEndpoint.php` (modified): `retrieveMedia()` sets `read_timeout`, `store()` sets `upload_timeout`, `destroy()` unchanged. Pattern: endpoint building an api-client `RequestContract`
-   `tests/Unit/MediaEndpointTimeoutTest.php` (new): limit per call kind, configured override, failure path. Pattern: `Http::fake` with a callback reading `$options['timeout']`
-   `README.md` (modified): the two env variables under "Set environment variables"
-   `.changeset/tdd-8403.md` (new): `"@henrotaym/laravel-trustup-media-io": minor`

## Sketch

Flow from trigger to effect:

1. `HasTrustupMedia::getTrustupMedia()` → `MediaEndpoint::get()`; `MediaRelationLoadingCallback::load()` → `MediaEndpoint::search()`; both → `retrieveMedia()`, which sets `Package::getConfig('read_timeout')` on the request [AC-1]
2. `HasTrustupMedia::addTrustupMedia()` (every `addTrustupMediaFrom*` funnels into it) → `MediaEndpoint::store()`, which sets `Package::getConfig('upload_timeout')` [AC-2]
3. `HasTrustupMedia::deleteTrustupMedia()` → `MediaEndpoint::destroy()`, left untouched: no `setTimeout()`, so the api-client sets no `Http::timeout()` and Laravel's default wait stays [AC-3]
4. api-client `Client` → `Http::timeout($seconds)`; an unanswered call raises a connection exception at the limit, `client->try()` turns it into a failed `TryResponse`, the endpoint calls `report()` and returns the failed response, as for an error answer today [AC-1, AC-2]

A read or upload answered within its limit takes the same path as today (edge case 1). Search and upload each get their own limit since each endpoint method sets it (edge case 2).

```php
// src/config/config.php (modified)
return [
    'media_url' => env('TRUSTUP_MEDIA_IO_URL', 'https://media.trustup.io'),
    'app_key' => env('TRUSTUP_APP_KEY'),
    'read_timeout' => (int) env('TRUSTUP_MEDIA_IO_READ_TIMEOUT', 3),
    'upload_timeout' => (int) env('TRUSTUP_MEDIA_IO_UPLOAD_TIMEOUT', 10),
];
```

```php
// src/Endpoints/MediaEndpoint.php (modified)
public function store(StoreMediaRequestContract $request): StoreMediaResponseContract
{
    $this->prepareMediaRequest($request);

    /** @var RequestContract */
    $clientRequest = app()->make(RequestContract::class);

    $clientRequest->setVerb('POST')
        ->setUrl('/')
        ->setIsMultipart(true)
        ->setTimeout(Package::getConfig('upload_timeout'))
        ->addData($this->storeRequestTransformer->toArray($request));

    /** @var StoreMediaResponseContract */
    $response = app()->make(StoreMediaResponseContract::class);
    $apiResponse = $this->client->try($clientRequest, 'Could not store media.');

    if ($apiResponse->failed()) {
        report($apiResponse->error());
    }

    return $response->setResponse($apiResponse);
}

protected function retrieveMedia(GetMediaRequestContract $request, string $verb, string $url, string $errorMessage): GetMediaResponseContract
{
    $this->prepareMediaRequest($request);

    /** @var RequestContract */
    $clientRequest = app()->make(RequestContract::class);
    $clientRequest->setVerb($verb)
        ->setUrl($url)
        ->setTimeout(Package::getConfig('read_timeout'));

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
```

## Slices overview

| Slice | Use case | ACs | Depends on |
| ----- | -------- | --- | ---------- |
| slice-01 | Media calls are bounded by kind | AC-1, AC-2, AC-3 | none |

## Coverage matrix

| AC | Slice(s) |
| --- | -------- |
| AC-1 | laravel-trustup-media-io slice-01 |
| AC-2 | laravel-trustup-media-io slice-01 |
| AC-3 | laravel-trustup-media-io slice-01 (by absence: `destroy()` sets no limit) |

worksite-api carries no AC of its own: it moves to `^2.2` and drops `TimeLimitedMediaCredential`.

## Architectural decisions

| Decision | Alternative rejected | Reason |
| -------- | -------------------- | ------ |
| Limit set in each `MediaEndpoint` method (D7) | Inferred from verb and path in `MediaCredential` | Search and upload are both `POST`; the endpoint knows the kind, and the limit survives a consumer replacing the credential |
| `(int)` cast in the config file | Raw env string passed to `setTimeout(int)` | Env values are strings; an empty value would otherwise raise a `TypeError` before `client->try()`. Cast, `""` becomes 0, which the api-client reads as no limit (D5) |
| Single slice (D8) | One slice per kind | Two lines of behaviour plus config; one test file covers the three kinds |

## Exposed contract

worksite-api's need (`product.md`, Impacted repos): the package's limits in place of its own copy.

-   **Package version**: `henrotaym/laravel-trustup-media-io` `^2.2` (this change ships as v2.2.0, minor, D6). worksite-api requires `^2.2` in its `composer.json`.
-   **Behaviour, no call change**: the consumer keeps calling the same `HasTrustupMedia` methods and `MediaEndpointContract` methods; failures keep their shape (failed response, reported).
    -   `get()` / `search()` (`getTrustupMedia`, relation loading): bounded by the read limit
    -   `store()` (`addTrustupMedia*`): bounded by the upload limit
    -   `destroy()` (`deleteTrustupMedia*`): no limit set by the package
-   **Configuration** (whole seconds, read once by the package config file):

| Env variable | Config key | Default | Applies to |
| --- | --- | --- | --- |
| `TRUSTUP_MEDIA_IO_READ_TIMEOUT` | `laravel_trustup_media_io.read_timeout` | 3 | `get()`, `search()` |
| `TRUSTUP_MEDIA_IO_UPLOAD_TIMEOUT` | `laravel_trustup_media_io.upload_timeout` | 10 | `store()` |

Values pass through as configured (D5): 0 or empty means no limit.

-   **Consumer migration**: the limits are set on the request by the endpoint, independently of the credential, so worksite-api can drop `TimeLimitedMediaCredential` and its `MediaEndpoint` client binding; its current 3 s and 10 s match the defaults, so no env variable is needed.
