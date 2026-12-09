<?php

namespace Elegant\Console;

trait ConfirmableTrait
{
    /**
     * Confirm before proceeding with the action.
     *
     * This method only asks for confirmation in production.
     * Pass --force to run the command without a prompt.
     *
     * @param string $warning
     * @param callable|bool|null $callback
     * @return bool
     */
    public function confirmToProceed(string $warning = 'Application In Production', $callback = null): bool
    {
        $callback = is_null($callback) ? $this->getDefaultConfirmCallback() : $callback;

        if (value($callback)) {
            if ($this->option('force')) {
                return true;
            }

            $this->alert($warning);

            if (!$this->confirm('Are you sure you want to run this command?')) {
                $this->warn('Command cancelled.');

                return false;
            }
        }

        return true;
    }

    /**
     * Determine whether the command should ask for confirmation.
     *
     * @return bool
     */
    protected function shouldConfirmToProceed(): bool
    {
        return \config_item('env') === 'production';
    }

    /**
     * Get the default confirmation callback.
     *
     * @return callable(): bool
     */
    protected function getDefaultConfirmCallback()
    {
        return function () {
            return $this->shouldConfirmToProceed();
        };
    }
}
