<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling;

use CeibaCms\Localization\Domain\Messages;
use CeibaCms\Localization\Infrastructure\FileCatalogueSource;

/** Compares the languages of a project: same keys, same :parameters, no empty texts, no HTML. */
final class CatalogueChecker
{
    private readonly FileCatalogueSource $files;

    public function __construct(private readonly ProjectConfig $config)
    {
        $this->files = new FileCatalogueSource([FileCatalogueSource::cmsPath(), ...$config->lang]);
    }

    /** @return array<string, string> "module.path" => text, in the reference language */
    public function keys(): array
    {
        $keys = [];
        foreach ($this->files->modules() as $module) {
            foreach ($this->files->messages($this->config->locales[0], $module) as $path => $text) {
                $keys["{$module}.{$path}"] = $text;
            }
        }

        return $keys;
    }

    /** @return list<string> problems */
    public function problems(): array
    {
        $problems = [];
        [$reference, $others] = [$this->config->locales[0], array_slice($this->config->locales, 1)];
        foreach ($this->files->modules() as $module) {
            $base = $this->files->messages($reference, $module);
            foreach ($base as $path => $text) {
                $problems = [...$problems, ...self::textProblems("{$module}.{$path}", $reference, $text)];
            }
            foreach ($others as $locale) {
                $texts = $this->files->messages($locale, $module);
                foreach (array_diff_key($base, $texts) as $path => $_) {
                    $problems[] = "{$module}.{$path}: missing in {$locale}";
                }
                foreach (array_diff_key($texts, $base) as $path => $_) {
                    $problems[] = "{$module}.{$path}: missing in {$reference}";
                }
                foreach (array_intersect_key($texts, $base) as $path => $text) {
                    $problems = [...$problems, ...self::textProblems("{$module}.{$path}", $locale, $text)];
                    if (Messages::parameters($text) !== Messages::parameters($base[$path])) {
                        $problems[] = "{$module}.{$path}: different :parameters in {$locale}";
                    }
                }
            }
        }

        return $problems;
    }

    /** @return list<string> */
    private static function textProblems(string $key, string $locale, string $text): array
    {
        $problems = trim($text) === '' ? ["{$key}: empty in {$locale}"] : [];
        if (preg_match('/<\s*\/?[a-z]/i', $text) === 1) {
            $problems[] = "{$key}: HTML in {$locale}";
        }

        return $problems;
    }
}
