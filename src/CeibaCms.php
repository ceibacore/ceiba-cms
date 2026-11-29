<?php

declare(strict_types=1);

namespace CeibaCms;

/**
 * Public entry point for Ceiba CMS.
 *
 * Allows host applications to configure CMS programmatically
 * without relying on framework-specific bootstrapping.
 *
 * Usage:
 *   \CeibaCms\CeibaCms::boot([
 *       'DB_DRIVER'   => 'mysql',
 *       'DB_HOST'     => '127.0.0.1',
 *       'DB_PORT'     => '3306',
 *       'DB_NAME'     => 'tenant_db',
 *       'DB_USER'     => 'db_user',
 *       'DB_PASS'     => 'secret',
 *       'DB_PREFIX'   => 'cms_',
 *   ]);
 *
 * The container built by container() is cached per process. Hosts that boot several application instances in one
 * process (PHPUnit with RefreshDatabase, Octane, queue workers) call reset() when an instance ends; boot() also
 * resets it whenever the given configuration differs from the current one.
 */
final class CeibaCms
{
    private function __construct() {}

    private static ?array $container = null;

    /**
     * Configure CMS from a key-value array instead of relying solely on environment variables.
     * Writes values to both $_ENV and putenv() for maximum compatibility. Drops the cached container
     * when any value changes, so the next container() call is built with the new configuration.
     *
     * @param array<string, string|int> $config
     */
    public static function boot(array $config = []): void
    {
        $changed = false;
        foreach ($config as $key => $value) {
            $value = (string) $value;
            if (($_ENV[$key] ?? getenv($key)) !== $value) {
                $changed = true;
            }
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }

        if ($changed) {
            self::reset();
        }
    }

    /**
     * Get the CMS dependency injection container.
     */
    public static function container(): array
    {
        if (self::$container === null) {
            self::$container = require __DIR__ . '/../bootstrap.php';
        }
        return self::$container;
    }

    /**
     * Drop the cached container; the next container() call builds a new one (new CeibaDB connection included).
     */
    public static function reset(): void
    {
        self::$container = null;
    }
}
