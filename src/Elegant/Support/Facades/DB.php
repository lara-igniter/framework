<?php

namespace Elegant\Support\Facades;

use Elegant\Database\Console\Migrations\FreshCommand;
use Elegant\Database\Console\Migrations\RefreshCommand;
use Elegant\Database\Console\Migrations\ResetCommand;
use Elegant\Database\Console\Migrations\RollbackCommand;

class DB extends Facade
{
    /**
     * Indicate if destructive Artisan commands should be prohibited.
     *
     * Prohibits: migrate:fresh, migrate:refresh, migrate:reset, and migrate:rollback.
     *
     * @param bool $prohibit
     * @return void
     */
    public static function prohibitDestructiveCommands(bool $prohibit = true): void
    {
        FreshCommand::prohibit($prohibit);
        RefreshCommand::prohibit($prohibit);
        ResetCommand::prohibit($prohibit);
        RollbackCommand::prohibit($prohibit);
    }

    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'db';
    }
}
