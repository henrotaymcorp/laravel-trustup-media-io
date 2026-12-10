# TDD implementation slice slice-01 : Media calls are bounded by kind

## Behavior List

1. `get()` carries the default read limit of 3 s — AC-1 (Then)
2. `search()` carries the default read limit of 3 s — AC-1 (Then)
3. `store()` carries the default upload limit of 10 s — AC-2 (Then)
4. `destroy()` carries no package-set limit (Laravel's 30 s) — AC-3
5. Configured `read_timeout` 5 and `upload_timeout` 20 replace the defaults — AC-1, AC-2 (configured)
6. `search()` and `store()` (both POST) keep their own limits — edge case 2
7. An unanswered call gives a failed response and is reported — AC-1, AC-2 (failure)
8. An answer within the limit gives a successful response — edge case 1

## Executed Cycles

Commits were not made: the launching instruction said "Do not commit". Red/Green commit SHAs are therefore N/A for every cycle. Test conventions follow the repo (PHPUnit classes with `#[Test]`, `Tests\TestCase`), not Pest.

### Cycle 1 — get() default read limit
- **RED**: `tests/Unit/MediaEndpointTimeoutTest.php` — `getting_media_stops_waiting_after_the_default_read_limit_of_3_seconds` — fails: request carries 30 instead of 3
- Red commit: N/A
- **GREEN**: `src/config/config.php` (`read_timeout`), `src/Endpoints/MediaEndpoint.php` (`retrieveMedia()` sets the limit)
- Green commit: N/A
- **REFACTOR**: None

### Cycle 2 — search() default read limit
- **RED**: `searching_media_stops_waiting_after_the_default_read_limit_of_3_seconds` — passes immediately (shares `retrieveMedia()`); behavior already existed after cycle 1, no code written
- **GREEN/REFACTOR**: None

### Cycle 3 — store() default upload limit
- **RED**: `storing_media_stops_waiting_after_the_default_upload_limit_of_10_seconds` — fails: carries 30 instead of 10
- **GREEN**: `src/config/config.php` (`upload_timeout`), `MediaEndpoint::store()` sets the limit
- **REFACTOR**: None

### Cycle 4 — destroy() unbounded
- **RED**: `destroying_media_keeps_the_default_wait_of_30_seconds` — passes immediately (destroy untouched); no code
- **GREEN/REFACTOR**: None

### Cycle 5 — configured limits
- **RED**: `configured_limits_replace_the_defaults` — passes immediately (config read through `Package::getConfig()`); no code
- **GREEN/REFACTOR**: None

### Cycle 6 — search and store keep their own limit
- **RED**: `a_search_and_a_store_sent_the_same_way_keep_their_own_limit` — passes immediately; no code

### Cycle 7 — unanswered call
- **RED**: `an_unanswered_call_gives_a_failed_response_and_is_reported` — passes immediately (existing `client->try()` + `report()` path); `trustup-server-authorization.authorization_value` is set in `setUp()` so the only reports are the endpoint's two `RequestRelatedException`

### Cycle 8 — answer within the limit
- **RED**: `an_answer_within_the_limit_gives_a_successful_response` — passes immediately; no code

### Coverage widening (user decision: Widen slice)
- Added `tests/Unit/MediaEndpointResponseTest.php`, 9 behavior tests through the real endpoint with `Http::fake`: media parsed from an answer (all getters, conversions, `toArray()`), empty answer, minimal attributes, setters, the two JSON resources, failed response serialization, failed `destroy()` reported, request with and without its own app key. All passed on first run since they cover existing behavior; no production code changed.

### Post-cycle fix
- `./cli analyse` flagged `Package::getConfig()` returning string for `setTimeout(int)` (2 new errors); `(int)` cast added at both call sites, inside the two `setTimeout()` lines.

## Affected Files
- src/config/config.php (modified)
- src/Endpoints/MediaEndpoint.php (modified)
- tests/Unit/MediaEndpointTimeoutTest.php (new)
- tests/Unit/MediaEndpointResponseTest.php (new, coverage widening, test only, no production code)
- README.md (modified)
- .changeset/tdd-8403.md (new, minor)

## Internal Checks
- ./cli lint --dirty : OK (pint fixes applied to config.php and both new tests; re-run PASS)
- ./cli analyse : OK (No errors)
- ./cli test --compact --strict-coverage : ALL GREEN (20 tests, 60 assertions, 0 files below 100%, exit 0; 1 PHPUnit deprecation from the pre-existing `@test` annotations)
- ./cli rector : OK (applied one test-file suggestion, re-ran lint, analyse and tests green)

## OpenAPI
- No API endpoints affected.

## Unaddressed Findings
- Coverage gate failed on six files untouched by this slice; user decided to widen the slice, covered by `MediaEndpointResponseTest.php`. Gate now passes.
- `getStatusCode()` on a failed (HTTP 500) response raises an error because the try response carries no HTTP response (`src/Responses/Media/_Private/MediaResponse.php:27`). Pre-existing, left untouched (no production change allowed here), not tested.
- Most scenarios of cycles 2 and 4 to 8 passed on first run because existing code already covered them; kept as regression tests.
- `git diff origin/main -- src/Endpoints/MediaEndpoint.php` shows the two `setTimeout()` calls with an `(int)` cast, needed by phpstan.
- Nothing committed, per instruction.
