<?php

namespace Elegant\Database\Console\Migrations;

use Elegant\Console\ConfirmableTrait;

class MigrateCommand extends BaseCommand
{
    use ConfirmableTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected string $signature = 'migrate
                                    {version? : Target migration version}
                                    {--pretend : Dump the SQL queries that would be run}
                                    {--force : Force the operation to run when in production}';

    /**
     * The default name (used for routing).
     *
     * @var string|null
     */
    protected static ?string $defaultName = 'migrate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected string $description = 'Run the database migrations';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        if (!$this->confirmToProceed()) {
            return 1;
        }

        $this->migrator()->run($this->argument('version'), (bool) $this->option('pretend'));

        return 0;
    }
}
