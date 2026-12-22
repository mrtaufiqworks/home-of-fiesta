<?php
declare(strict_types=1);

namespace Hof\Core;

/** Work executed after the response has been flushed (e.g. sending queued email). */
final class Deferred
{
    private static array $jobs = [];

    public static function add(callable $job): void
    {
        self::$jobs[] = $job;
    }

    public static function run(): void
    {
        foreach (self::$jobs as $job) {
            try {
                $job();
            } catch (\Throwable $e) {
                error_log('[deferred] ' . $e->getMessage());
            }
        }
        self::$jobs = [];
    }
}
