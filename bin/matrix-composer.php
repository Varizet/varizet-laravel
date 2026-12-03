<?php

// Writes composer.l<laravel>.json: composer.json pinned to one Laravel major, resolved for the
// lowest PHP that major supports, installed into vendor-l<laravel>/ (see bin/test-matrix.sh).
// Laravel 9 only runs on PHPUnit 9, which cannot read phpunit.xml.dist (PHPUnit 10 format), so
// that leg also gets phpunit.l9.xml.
[$_, $laravel, $php] = $argv + [null, null, null];
$testbench = ['9' => '^7.0', '10' => '^8.0', '11' => '^9.0', '12' => '^10.0', '13' => '^11.0'][$laravel] ?? null;
if ($testbench === null || !preg_match('/^\d+\.\d+$/', (string) $php)) {
    fwrite(STDERR, "usage: matrix-composer.php <9|10|11|12|13> <php x.y>\n");
    exit(1);
}
$c = json_decode((string) file_get_contents(__DIR__ . '/../composer.json'), true, 512, JSON_THROW_ON_ERROR);
$c['require-dev']['orchestra/testbench'] = $testbench;
foreach (['console', 'contracts', 'http', 'routing', 'support'] as $p) {
    $c['require']['illuminate/' . $p] = '^' . $laravel . '.0';
}
$c['config']['platform']['php'] = $php . '.0';
$c['config']['vendor-dir'] = 'vendor-l' . $laravel;
if (in_array($laravel, ['9', '10', '11'], true)) {
    // Laravel 9, 10 and 11 are past their security support and their releases have open
    // advisories; these legs only prove the package still runs there. Apps on them should upgrade.
    $c['config']['policy']['advisories']['block'] = false;
}
file_put_contents(__DIR__ . "/../composer.l{$laravel}.json", json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

if ($laravel === '9') {
    file_put_contents(__DIR__ . '/../phpunit.l9.xml', <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                 xsi:noNamespaceSchemaLocation="vendor-l9/phpunit/phpunit/phpunit.xsd"
                 bootstrap="vendor-l9/autoload.php"
                 colors="true"
                 cacheResult="false"
                 failOnWarning="true"
                 failOnRisky="true">
            <testsuites>
                <testsuite name="feature">
                    <directory>tests/Feature</directory>
                </testsuite>
            </testsuites>
        </phpunit>

        XML);
}
