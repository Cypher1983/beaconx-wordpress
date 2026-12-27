<?php

namespace WatchTowerX\BeaconXWP\Support;

/**
 * Runs shell commands where the host allows it. Many shared hosts disable
 * shell_exec, and calling a disabled function is a fatal error on PHP 8.
 */
class Shell
{
    /**
     * The command's output, or null if it cannot run or prints nothing.
     */
    public static function run(string $command): ?string
    {
        if (!function_exists('shell_exec')) {
            return null;
        }

        $output = @shell_exec($command);

        return is_string($output) && $output !== '' ? $output : null;
    }
}
