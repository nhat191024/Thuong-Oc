<?php

use Symfony\Component\Process\Process;

function railpackFile(string $path): string
{
    return file_get_contents(dirname(__DIR__, 2).'/'.$path);
}

it('requires PHP 8.5 so Railpack does not pick an older image', function () {
    $composer = json_decode(railpackFile('composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($composer['require']['php'])->toBe('^8.5');
});

it('stops the Railpack build when PHP is older than the security release', function (string $version, int $expectedExitCode) {
    $configuration = json_decode(railpackFile('railpack.json'), true, 512, JSON_THROW_ON_ERROR);
    $command = $configuration['steps']['build']['commands'][0];
    $script = str_replace('PHP_VERSION', var_export($version, true), substr($command, 8, -1));
    $process = new Process([PHP_BINARY, '-r', $script]);

    expect($process->run())->toBe($expectedExitCode);
})->with([
    'last vulnerable release' => ['8.5.13', 1],
    'patched release' => ['8.5.14', 0],
]);

it('starts the web server, queue workers and scheduler', function () {
    expect(railpackFile('start-container.sh'))
        ->not->toContain("\r")
        ->toContain('docker-php-entrypoint --config /Caddyfile')
        ->toContain('queue:work redis --queue=default,media')
        ->toContain('schedule:work')
        ->toContain('exec supervisord');
});

it('pins a pnpm release that understands the workspace file', function () {
    $package = json_decode(railpackFile('package.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($package['packageManager'])->toStartWith('pnpm@11.');
});
