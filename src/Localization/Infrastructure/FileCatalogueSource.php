<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Infrastructure;

use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\Messages;
use CeibaCms\Localization\Domain\ModuleName;

/** Texts of the lang folders: the CMS one first, then the host's; a later folder wins. */
final class FileCatalogueSource
{
    /** @var array<string, array<string, string>> */
    private array $loaded = [];

    /** @param list<string> $paths */
    public function __construct(private readonly array $paths)
    {
    }

    public static function cmsPath(): string
    {
        return dirname(__DIR__, 3) . '/lang';
    }

    /** @return array<string, string> */
    public function messages(string $locale, string $module): array
    {
        if (!LocaleCode::valid($locale) || !ModuleName::valid($module)) {
            return [];
        }

        return $this->loaded["{$locale}|{$module}"] ??= $this->read($locale, $module);
    }

    /** Changes when a file changes: part of the cache version, so a deploy never serves old texts. */
    public function fingerprint(string $locale, string $module): string
    {
        $stamp = '';
        foreach ($this->files($locale, $module) as $file) {
            $stamp .= $file . '|' . filemtime($file) . '|' . filesize($file) . ';';
        }

        return substr(hash('sha256', $stamp), 0, 12);
    }

    /** @return list<string> every module with a file, in any language */
    public function modules(): array
    {
        $modules = [];
        foreach ($this->paths as $path) {
            foreach ([...glob("{$path}/*/*.php") ?: [], ...glob("{$path}/*/*/*.php") ?: []] as $file) {
                [$locale, $module] = explode('/', substr($file, strlen($path) + 1, -4), 2);
                if (LocaleCode::valid($locale) && ModuleName::valid($module)) {
                    $modules[$module] = true;
                }
            }
        }
        ksort($modules);

        return array_keys($modules);
    }

    /** @return array<string, string> */
    private function read(string $locale, string $module): array
    {
        $messages = [];
        foreach ($this->files($locale, $module) as $file) {
            $lines = require $file;
            $messages = array_replace($messages, is_array($lines) ? Messages::flatten($lines) : []);
        }

        return $messages;
    }

    /** @return list<string> */
    private function files(string $locale, string $module): array
    {
        if (!LocaleCode::valid($locale) || !ModuleName::valid($module)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (string $path): string => "{$path}/{$locale}/{$module}.php", $this->paths),
            is_file(...),
        ));
    }
}
