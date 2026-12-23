<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** Module of a text = its file under lang/{locale}/: "common", "cms/media". One folder level at most. */
final class ModuleName
{
    private const PATTERN = '/^[a-z][a-z0-9_]*(\/[a-z][a-z0-9_]*)?$/D';

    public static function valid(mixed $module): bool
    {
        return is_string($module) && strlen($module) <= 100 && preg_match(self::PATTERN, $module) === 1;
    }

    /** @return array{0: string, 1: string}|null [module, path] of "cms/media.upload.title"; null when it is not a key */
    public static function split(string $key): ?array
    {
        [$module, $path] = array_pad(explode('.', $key, 2), 2, '');

        return self::valid($module) && $path !== '' ? [$module, $path] : null;
    }
}
