<?php

namespace WatchTowerX\BeaconXWP\Metrics;

use WatchTowerX\BeaconXWP\Metrics\System\CpuInfo;
use WatchTowerX\BeaconXWP\Metrics\System\DiskUsage;
use WatchTowerX\BeaconXWP\Metrics\System\Iostat;
use WatchTowerX\BeaconXWP\Metrics\System\MemInfo;
use WatchTowerX\BeaconXWP\Metrics\System\OsUpdates;
use WatchTowerX\BeaconXWP\Metrics\System\ProcNetDev;
use WatchTowerX\BeaconXWP\Metrics\System\ProcStat;
use WatchTowerX\BeaconXWP\Metrics\System\ProcUptime;
use WatchTowerX\BeaconXWP\Metrics\System\WindowsCim;
use WatchTowerX\BeaconXWP\Support\Log;
use WatchTowerX\BeaconXWP\Support\Shell;

/**
 * The report's `system` key: the server's usage, size, uptime and pending
 * updates, with the same keys as BeaconX for Laravel. A value the host does
 * not let PHP read is null.
 */
class SystemMetrics
{
    /** Time between the two readings CPU usage is measured over */
    private const CPU_SAMPLE_MICROSECONDS = 500000;

    /** @var string */
    private $diskPath;

    public function __construct(string $diskPath)
    {
        $this->diskPath = $diskPath;
    }

    public function collect(): array
    {
        $windows = PHP_OS_FAMILY === 'Windows'
            ? $this->attempt('Failed to read Windows metrics', function () {
                return WindowsCim::read();
            }, null)
            : null;

        return [
            'disk' => $this->attempt('Failed to get disk usage', function () {
                return DiskUsage::percent($this->diskPath);
            }, null),
            'ram' => $windows['ram'] ?? $this->fromFile('/proc/meminfo', [MemInfo::class, 'usedPercent']),
            'cpu' => $windows['cpu'] ?? $this->attempt('Failed to get CPU usage', function () {
                return $this->cpuPercent();
            }, null),
            'network' => $this->attempt('Failed to get network stats', function () {
                return $this->network();
            }, ['rx' => 0, 'tx' => 0, 'interfaces' => []]),
            'disk_io' => $this->attempt('Failed to get disk I/O', function () {
                return $this->diskIo();
            }, ['reads' => 0, 'writes' => 0, 'devices' => []]),
            'uptime' => $windows['uptime'] ?? $this->fromFile('/proc/uptime', [ProcUptime::class, 'seconds']),
            'load_avg' => $this->attempt('Failed to get load average', function () {
                return $this->loadAverage();
            }, ['1m' => null, '5m' => null, '15m' => null]),
            'cpu_cores' => $this->cpuCores(),
            'ram_total_mb' => $windows['ram_total_mb'] ?? $this->fromFile('/proc/meminfo', [MemInfo::class, 'totalMb']),
            'disk_total_gb' => $this->attempt('Failed to get disk size', function () {
                return DiskUsage::totalGb($this->diskPath);
            }, null),
            'updates' => $this->attempt('Failed to check for OS updates', function () {
                return OsUpdates::read();
            }, ['reboot_required' => null, 'pending' => null, 'security' => null, 'checked_at' => null]),
        ];
    }

    private function cpuPercent(): ?float
    {
        $before = $this->read('/proc/stat');
        if ($before !== null) {
            usleep(self::CPU_SAMPLE_MICROSECONDS);
            $busy = ProcStat::busyPercent($before, (string) $this->read('/proc/stat'));
            if ($busy !== null) {
                return $busy;
            }
        }

        // Without /proc/stat (macOS, BSD), estimate from the load per core
        $load = $this->loadAverage()['1m'];
        $cores = $this->cpuCores() ?? (int) Shell::run('nproc 2>/dev/null || sysctl -n hw.ncpu 2>/dev/null');

        return $load === null || $cores < 1 ? null : round(min($load / $cores * 100, 100), 2);
    }

    private function cpuCores(): ?int
    {
        if (PHP_OS_FAMILY === 'Windows') {
            // Set by Windows for every process
            $cores = (int) getenv('NUMBER_OF_PROCESSORS');

            return $cores > 0 ? $cores : null;
        }

        return $this->fromFile('/proc/cpuinfo', [CpuInfo::class, 'cores']);
    }

    /**
     * @return array{'1m': ?float, '5m': ?float, '15m': ?float}
     */
    private function loadAverage(): array
    {
        // Not available on Windows
        $load = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;

        if (!is_array($load) || count($load) < 3) {
            return ['1m' => null, '5m' => null, '15m' => null];
        }

        return ['1m' => round($load[0], 2), '5m' => round($load[1], 2), '15m' => round($load[2], 2)];
    }

    /**
     * Bytes since boot over every real interface.
     */
    private function network(): array
    {
        $contents = $this->read('/proc/net/dev');
        $interfaces = $contents === null ? [] : ProcNetDev::interfaces($contents, ProcNetDev::lowerDevices());

        return [
            'rx' => array_sum(array_column($interfaces, 'rx')),
            'tx' => array_sum(array_column($interfaces, 'tx')),
            'interfaces' => $this->named($interfaces),
        ];
    }

    /**
     * Reads and writes per second over every whole disk.
     */
    private function diskIo(): array
    {
        // LC_ALL=C keeps the decimal separator a dot
        $output = PHP_OS_FAMILY === 'Windows' ? null : Shell::run('LC_ALL=C iostat -dx 1 1 2>/dev/null');
        $devices = $output === null ? [] : Iostat::devices($output);

        return [
            'reads' => round(array_sum(array_column($devices, 'reads')), 2),
            'writes' => round(array_sum(array_column($devices, 'writes')), 2),
            'devices' => $this->named($devices),
        ];
    }

    /**
     * Turns ['eth0' => ['rx' => 1]] into [['name' => 'eth0', 'rx' => 1]].
     */
    private function named(array $values): array
    {
        return array_map(function ($name, array $value) {
            return ['name' => (string) $name] + $value;
        }, array_keys($values), $values);
    }

    /**
     * What $parse reads from the file's contents, or null if the file cannot
     * be read: missing off Linux, and blocked by open_basedir on many hosts.
     *
     * @return mixed
     */
    private function fromFile(string $file, callable $parse)
    {
        return $this->attempt("Failed to read {$file}", function () use ($file, $parse) {
            $contents = $this->read($file);

            return $contents === null ? null : $parse($contents);
        }, null);
    }

    private function read(string $file): ?string
    {
        $contents = @file_get_contents($file);

        return $contents === false ? null : $contents;
    }

    /**
     * One metric failing must not cost the rest of the report.
     *
     * @param mixed $default
     * @return mixed
     */
    private function attempt(string $message, callable $metric, $default)
    {
        try {
            return $metric();
        } catch (\Throwable $e) {
            Log::warn($message, $e);

            return $default;
        }
    }
}
