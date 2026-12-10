#!/bin/sh
set -eu

strict_coverage=0
phpunit_args=""
for arg in "$@"; do
    case "$arg" in
        --compact) ;;
        --strict-coverage) strict_coverage=1 ;;
        *) phpunit_args="$phpunit_args $arg" ;;
    esac
done

if [ "$strict_coverage" -eq 0 ]; then
    exec ./vendor/bin/phpunit $phpunit_args
fi

./vendor/bin/phpunit --coverage-clover build/coverage.xml $phpunit_args

base=$(git merge-base HEAD origin/main)
changed_sources=$(git diff --name-only --diff-filter=AM "$base" -- src/; git ls-files --others --exclude-standard -- src/)

if [ -z "$changed_sources" ]; then
    exit 0
fi

php scripts/coverage-gaps.php build/coverage.xml $changed_sources
