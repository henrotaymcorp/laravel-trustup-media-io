# TDD-8403 - Add timeouts to media reads, searches and uploads

## Summary
- Media reads, searches and uploads now give up quickly when the media server is unreachable, report the failure and return a failed result, instead of holding a request worker for up to 30 seconds.
- Defaults are 3 seconds for reads and searches and 10 seconds for uploads, chosen from measured latencies (99% of reads under 188 ms, searches under 320 ms, uploads under 1.4 s). Both can be overridden through env variables.
- Deletions keep the 30 second framework default, since they are slow by nature.

## Changes
### Endpoints
- No HTTP route changed; this is a client library calling the media server.
- `src/Endpoints/MediaEndpoint.php`: reads and searches set the read limit, uploads set the upload limit, deletions set none. A call hitting its limit follows the existing failure path (caught, reported, failed result).

### Configuration
- `src/config/config.php`: new `read_timeout` (default 3) and `upload_timeout` (default 10), cast to integer so an empty value means no limit.
- `TRUSTUP_MEDIA_IO_READ_TIMEOUT` and `TRUSTUP_MEDIA_IO_UPLOAD_TIMEOUT` override the defaults; 0 or empty means no limit.

### Database
- No migration.

### Tests
- `tests/Unit/MediaEndpointTimeoutTest.php`: limits per call kind, configured override, failure and success paths.
- `tests/Unit/MediaEndpointResponseTest.php`: regression tests on existing response behavior, added to reach the 100% coverage gate (no production code).

### Documentation
- README documents the two env variables and their defaults.
- OpenAPI not applicable, the package exposes no API.
- Changeset added (minor).

### Commits reviewers can skip
- `3f1f4a3` tooling: `./cli` lint, analyse, rector and strict-coverage commands, git and pcov in the image, rector config and phpstan baseline, one-time rector and pint pass.
- `a7a889b` formatting only: pint applied to files this feature does not touch.

## Notes
- Known pre-existing issue, left untouched: reading the HTTP status code of a connection-level failed response raises an error (`src/Responses/Media/_Private/MediaResponse.php:27`).
- Follow-up in another repo: worksite-api must move to the new package version and drop its local copy of the limits.

## PR URL
https://github.com/henrotaymcorp/laravel-trustup-media-io/pull/4
