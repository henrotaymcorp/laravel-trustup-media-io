# Coverage fixes

## Files touched
- None. `./cli test --strict-coverage` reported 0 file(s) below 100% on the first run (20 tests, 60 assertions). No test added.

## Tests added
- None.

## Implicit gaps (no test added)
- None.

## Suspected dead code
- None.

## Notes
- `./cli lint` auto-formats: it rewrote 15 pre-existing files under `src/` and `tests/TestCase.php` (quotes, import order, blank line after `<?php`, trailing commas, final newline). Style-only changes, staged with `git add src tests`. `specs/tdd-8403/state.json` is modified by the orchestrator and left unstaged.

## Commands executed
- ./cli test --strict-coverage : PASS (0 file(s) below 100%)
- ./cli lint : OK
- ./cli analyse : OK
