<?php

namespace Elegant\Console;

trait Prohibitable
{
    /**
     * Indicates if the command should be prohibited from running.
     *
     * @var bool
     */
    protected static $prohibitedFromRunning = false;

    /**
     * Indicate whether the command should be prohibited from running.
     *
     * @param bool $prohibit
     * @return void
     */
    public static function prohibit(bool $prohibit = true): void
    {
        static::$prohibitedFromRunning = $prohibit;
    }

    /**
     * Determine if the command is prohibited from running and display a warning if so.
     *
     * --force does not bypass this check.
     *
     * @param bool $quiet
     * @return bool
     */
    protected function isProhibited(bool $quiet = false): bool
    {
        if (!static::$prohibitedFromRunning) {
            return false;
        }

        if (!$quiet) {
            $this->warn('This command is prohibited from running in this environment.');
        }

        return true;
    }
}
