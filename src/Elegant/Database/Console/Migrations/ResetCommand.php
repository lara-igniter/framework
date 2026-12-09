<?php

namespace Elegant\Database\Console\Migrations;

use Elegant\Console\Prohibitable;

class ResetCommand extends MigrateCommand
{
    use Prohibitable;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected string $signature = 'migrate:reset
                                    {--force : Force the operation to run when in production}';

    /**
     * The default name (used for routing).
     *
     * @var string|null
     */
    protected static ?string $defaultName = 'migrate:reset';

    /**
     * The console command description.
     *
     * @var string
     */
    protected string $description = 'Rollback all database migrations';

    /**
     * Execute the console command.
     * @return int
     */
    public function handle(): int
    {
        if ($this->isProhibited() || !$this->confirmToProceed()) {
            return 1;
        }

        $this->migrator()->reset();

        return 0;
    }
}
