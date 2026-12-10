# Summary : Media calls stop waiting on an unreachable media server

## Product Intention
Applications using this media package waited up to 30 seconds per call when the media server was unreachable, which exhausted request workers during the 2026-12-10 network incident. Target user: any consuming application (for example the worksite application). Delivered value: reads, searches and uploads give up quickly and fail cleanly, so an incident on the media server no longer slows the whole application.

## Delivered ACs
- AC-1 : Reads and searches give up after a short limit - an unanswered read or search stops after 3 seconds by default (or the configured read limit), is reported to error monitoring and returns a failed result.
- AC-2 : Uploads give up after a longer limit - an unanswered upload stops after 10 seconds by default (or the configured upload limit), is reported and returns a failed result.
- AC-3 : Deletions keep their current waiting time - deletions set no limit and keep the framework default wait of 30 seconds.

Edge cases also covered: an answer within the limit behaves as before, and a search and an upload (both sent the same way) each keep their own limit.

## Main Technical Changes

### Endpoints
- None. No HTTP route of this package changed; it is a client library calling the media server.

### Migrations
- None.

### New Components
- None. No new production class.

### Notable Modifications
- Media endpoint (`src/Endpoints/MediaEndpoint.php`): reads and searches (shared retrieval path) set the read limit on their request, uploads set the upload limit, deletions set none. A call that hits its limit follows the existing failure path (caught, reported, failed result).
- Package config (`src/config/config.php`): new `read_timeout` (default 3) and `upload_timeout` (default 10) keys, fed by env variables and cast to integer so an empty value becomes 0, meaning no limit.
- README: documents the two env variables and their defaults.
- Changeset `.changeset/tdd-8403.md`: minor release.
- Tests: new `tests/Unit/MediaEndpointTimeoutTest.php` (limits per call kind, configured override, failure and success paths) and `tests/Unit/MediaEndpointResponseTest.php` (regression tests on existing response behavior, added to reach the 100% coverage gate; no production code).
- Unrelated formatting: a separate commit applied pint to files this feature does not touch, also required by the quality gate.

## Environment Variables
- `TRUSTUP_MEDIA_IO_READ_TIMEOUT` - seconds a read or search waits for the media server, default 3 (optional)
- `TRUSTUP_MEDIA_IO_UPLOAD_TIMEOUT` - seconds an upload waits for the media server, default 10 (optional)

## Points of Attention
- Performance : limits are chosen from measured latencies (99% of reads under 188 ms, searches under 320 ms, uploads under 1.4 s), so normal traffic is unaffected.
- Behavior : a value of 0 or an empty env value means no limit; the integer cast prevents a type error on an empty value.
- Security : no Policy or middleware change.
- OpenAPI : not applicable, the package exposes no API endpoints.
- Quality gate : GO on lint, static analysis, test coverage, rector and OpenAPI checks.
- Known pre-existing issue, left untouched: reading the HTTP status code of a failed (connection-level) response raises an error (`src/Responses/Media/_Private/MediaResponse.php:27`).
- Artifact: not published, per instruction.

## Out of Scope (explicit)
- Retrying a call that reached its limit
- A configurable limit for deletions
- Limits of other packages or applications calling other servers
- Consumer side: worksite-api must move to the new package version and drop its local copy of the limits (separate repo)

## Cross-slice Architecture & Integration
Single slice, so no cross-slice split. The limit is set where each call kind is known without inference: the endpoint methods. Search and upload are both `POST`, so inferring the kind from verb and path (for example in the credential object) was rejected. As a result the limit still applies when a consumer replaces the package's credential, as worksite-api does today. Limits are read from package config through the same mechanism as the media URL and app key. The underlying API client applies a timeout only when one is set, which is why deletions keep the 30 second default. No global review verdict exists; this section draws on the plan and the quality gate verdict.

## Metrics
- Slices : 1
- Tests added : about 18 (9 timeout tests, 9 response regression tests); suite total 20 tests, 60 assertions
- Coverage : 100% on all files (strict coverage gate passes, 0 files below 100%)
