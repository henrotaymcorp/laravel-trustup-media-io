# Slice 1: Media calls are bounded by kind

## Covered ACs
- **AC-1**: an unanswered read or search stops after the configured read limit (default 3 s), is reported, and returns a failed response
- **AC-2**: an unanswered upload stops after the configured upload limit (default 10 s), is reported, and returns a failed response
- **AC-3**: a deletion keeps today's wait, no short limit

## Dependencies
None.

## Objective
Today no media call sets a time limit, so each waits up to Laravel's 30 s default when media.trustup.io does not answer. `MediaEndpoint` builds every request, and already knows its kind: `retrieveMedia()` (behind `get()` and `search()`) sets the read limit, `store()` sets the upload limit, `destroy()` sets none. Limits are whole seconds read from this package's config, fed by env variables. The api-client applies `Http::timeout()` only when the request has a limit; an expired limit raises a connection exception that `client->try()` already turns into a failed response, which the endpoint already reports.

## Files
- `src/config/config.php` (modified): add `'read_timeout' => (int) env('TRUSTUP_MEDIA_IO_READ_TIMEOUT', 3)` and `'upload_timeout' => (int) env('TRUSTUP_MEDIA_IO_UPLOAD_TIMEOUT', 10)`; the cast makes an env string fit `setTimeout(int)`, and turns an empty value into 0 (no limit, D5)
- `src/Endpoints/MediaEndpoint.php` (modified): in `retrieveMedia()`, `->setTimeout(Package::getConfig('read_timeout'))` on the client request; in `store()`, `->setTimeout(Package::getConfig('upload_timeout'))`; `destroy()` unchanged
- `tests/Unit/MediaEndpointTimeoutTest.php` (new): extends `Tests\TestCase`, resolves `MediaEndpointContract` from the container, sets `laravel_trustup_media_io.media_url` and `app_key` config
- `README.md` (modified): add `TRUSTUP_MEDIA_IO_READ_TIMEOUT=` and `TRUSTUP_MEDIA_IO_UPLOAD_TIMEOUT=` to "Set environment variables", with their defaults (3 and 10 seconds) and what they bound
- `.changeset/tdd-8403.md` (new): `"@henrotaym/laravel-trustup-media-io": minor`, one line: media reads and searches are limited to 3 s and uploads to 10 s, configurable through the two env variables
- `vendor/henrotaym/laravel-api-client/src/Client.php` (read only): `if ($request->hasTimeout()) { $client->timeout($request->timeout()); }`
- `vendor/henrotaym/laravel-api-client/src/Request.php` (read only): `setTimeout(int $durationInSeconds)`

## Expected tests
Capture the timeout with `Http::fake(function ($request, array $options) use (&$timeouts) { $timeouts[] = $options['timeout'] ?? null; return Http::response([...]); })`; the stub handler passes Guzzle's options as second argument (Laravel v12.52.0 `PendingRequest::buildStubHandler()`).

- Nominal (AC-1): given no limit configured, when `get()` runs, then the request carries `timeout` 3; same for `search()`
- Nominal (AC-2): given no limit configured, when `store()` runs, then the request carries `timeout` 10
- AC-3: when `destroy()` runs, then the request carries no package-set timeout (Laravel's default 30)
- Configured (AC-1, AC-2): given `read_timeout` 5 and `upload_timeout` 20 in config, then `get()`/`search()` carry 5 and `store()` carries 20
- Failure (AC-1, AC-2): given `Http::fake(fn () => Http::failedConnection())`, when `search()` (and `store()`) runs, then the response is failed and the error is reported (`Exceptions::fake()` then `Exceptions::assertReported(...)`, or the endpoint's existing `report()` observed)
- Edge (spec edge case 1): an answer within the limit gives the same successful response as today
- Edge (spec edge case 2): `search()` and `store()` are both `POST` yet carry 3 and 10 respectively

## Verification
- [ ] `./cli test`: all tests pass
- [ ] `./cli analyse`: no new errors (main already reports 4, in `src/Endpoints/MediaEndpoint.php` and `src/Models/Traits/HasTrustupMedia.php`)
- [ ] `git diff origin/main -- src/Endpoints/MediaEndpoint.php` shows only the two `setTimeout()` calls
