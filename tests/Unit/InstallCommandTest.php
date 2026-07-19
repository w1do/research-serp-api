<?php

use Illuminate\Support\Facades\Artisan;

it('publishes the package configuration file idempotently', function () {
    $configPath = config_path('polzaai-serp-research.php');

    if (file_exists($configPath)) {
        unlink($configPath);
    }

    Artisan::call('polzaai-serp-research:install');
    expect(file_exists($configPath))->toBeTrue();

    // Running the command again must not fail (idempotent, no --force).
    Artisan::call('polzaai-serp-research:install');
    expect(file_exists($configPath))->toBeTrue();

    unlink($configPath);
});
