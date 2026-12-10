<?php

[, $cloverPath] = $argv + [null, null];
$prefixes = array_slice($argv, 2);

if ($cloverPath === null || ! is_file($cloverPath)) {
    fwrite(STDERR, "Clover report not found\n");
    exit(2);
}

$root = getcwd().'/';
$gaps = [];

foreach (simplexml_load_file($cloverPath)->xpath('//file') as $file) {
    $path = str_replace($root, '', (string) $file['name']);

    if ($prefixes !== [] && ! array_filter($prefixes, fn (string $prefix) => str_starts_with($path, $prefix))) {
        continue;
    }

    $uncovered = [];

    foreach ($file->line as $line) {
        if ((string) $line['type'] === 'stmt' && (int) $line['count'] === 0) {
            $uncovered[] = (int) $line['num'];
        }
    }

    if ($uncovered !== []) {
        $gaps[$path] = $uncovered;
    }
}

ksort($gaps);

foreach ($gaps as $path => $lines) {
    echo $path.': '.implode(',', $lines).PHP_EOL;
}

echo count($gaps).' file(s) below 100%'.PHP_EOL;

exit($gaps === [] ? 0 : 1);
