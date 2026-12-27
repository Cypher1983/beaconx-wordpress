<?php

namespace WatchTowerX\BeaconXWP\Tests\Metrics;

use PHPUnit\Framework\TestCase;
use WatchTowerX\BeaconXWP\Metrics\CacheMetrics;

class CacheMetricsTest extends TestCase
{
    public function test_without_a_drop_in_the_cache_is_the_database(): void
    {
        $this->assertSame('database', (new CacheMetrics(new \stdClass(), false))->collect()['driver']);
    }

    public function test_an_unknown_drop_in_is_external(): void
    {
        $this->assertSame('external', (new CacheMetrics(new \stdClass(), true))->collect()['driver']);
    }

    /**
     * @dataProvider info
     */
    public function test_it_reads_the_redis_statistics(array $info): void
    {
        $this->assertSame(
            ['driver' => 'redis', 'size' => 42, 'hits' => 90, 'misses' => 10, 'server_version' => '7.2.4'],
            (new CacheMetrics($this->cache($info), true))->collect()
        );
    }

    public static function info(): array
    {
        return [
            'phpredis' => [['redis_version' => '7.2.4', 'keyspace_hits' => 90, 'keyspace_misses' => 10]],
            'Predis' => [['Server' => ['redis_version' => '7.2.4'], 'Stats' => ['keyspace_hits' => '90', 'keyspace_misses' => '10']]],
        ];
    }

    private function cache(array $info): object
    {
        $redis = new class($info) {
            /** @var array */
            private $info;

            public function __construct(array $info)
            {
                $this->info = $info;
            }

            public function info(): array
            {
                return $this->info;
            }

            public function dbsize(): int
            {
                return 42;
            }
        };

        return new class($redis) {
            /** @var object */
            private $redis;

            public function __construct(object $redis)
            {
                $this->redis = $redis;
            }

            public function redis_instance(): object
            {
                return $this->redis;
            }
        };
    }
}
