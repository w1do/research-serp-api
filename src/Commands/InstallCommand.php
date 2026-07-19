<?php

namespace PolzaAi\SerpResearch\Commands;

use Illuminate\Console\Command;

final class InstallCommand extends Command
{
    protected $signature = 'polzaai-serp-research:install';

    protected $description = 'Publishes the polzaai/serp-research configuration file.';

    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'polzaai-serp-research-config', '--force' => false]);

        $this->components->info('polzaai/serp-research installed.');

        return self::SUCCESS;
    }
}
