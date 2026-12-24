<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Application;

use CeibaCms\Localization\Domain\Exception\I18nException;
use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\LocalizationHost;
use CeibaCms\Localization\Domain\OverrideLayer;
use CeibaCms\Localization\Domain\ProtectsModules;
use CeibaCms\Localization\Infrastructure\FileCatalogueSource;

/**
 * The texts of Ceiba: CMS files, host files, then the changes of each layer of the request (platform, academy).
 * A failing database or cache never breaks a screen: the files answer.
 */
final class Catalogue
{
    private readonly FileCatalogueSource $files;

    /** @var array<string, string> scope => revision, read once per request (a catalogue lives as long as a request) */
    private array $revisions = [];

    /** @param \Closure(): string $defaultLocale */
    public function __construct(private readonly LocalizationHost $host, private readonly \Closure $defaultLocale)
    {
        $this->files = new FileCatalogueSource([FileCatalogueSource::cmsPath(), ...$host->langPaths()]);
    }

    /** @return list<string> */
    public function modules(): array
    {
        return $this->files->modules();
    }

    public function isPublic(string $module): bool
    {
        return self::matches($module, $this->host->publicModules());
    }

    /** An academy changes public modules, except the ones the host protects. */
    public function isEditableByAcademy(string $module): bool
    {
        return $this->isPublic($module)
            && !($this->host instanceof ProtectsModules && self::matches($module, $this->host->protectedModules()));
    }

    /** @param list<string> $patterns */
    private static function matches(string $module, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if ($pattern === $module || (str_ends_with($pattern, '*') && str_starts_with($module, substr($pattern, 0, -1)))) {
                return true;
            }
        }

        return false;
    }

    /** Complete texts of a module: what a language lacks comes from its base language, then the default one. @return array<string, string> */
    public function messages(string $locale, string $module): array
    {
        $messages = [];
        foreach (LocaleCode::chain($locale, ($this->defaultLocale)()) as $code) {
            $messages = array_replace($messages, $this->own($code, $module));
        }

        return $messages;
    }

    /** Texts of one language, without falling back to another. @return array<string, string> */
    public function own(string $locale, string $module): array
    {
        $messages = $this->files->messages($locale, $module);
        foreach ($this->layers($module) as $layer) {
            $messages = array_replace($messages, $this->overrides($layer, $locale, $module));
        }

        return $messages;
    }

    /** Texts of the files, before any change from a panel. @return array<string, string> */
    public function original(string $locale, string $module): array
    {
        return $this->files->messages($locale, $module);
    }

    /** Changes with every deploy and every saved text of the module; safe to use as an ETag or a cache key. */
    public function version(string $locale, string $module): string
    {
        $parts = '';
        foreach (LocaleCode::chain($locale, ($this->defaultLocale)()) as $code) {
            $parts .= $code . $this->files->fingerprint($code, $module);
        }
        foreach ($this->layers($module) as $layer) {
            $parts .= $layer->scope . $this->revision($layer);
        }

        return substr(hash('sha256', $parts), 0, 16);
    }

    /** Every cached text of the scope becomes unreachable. Call after any write. */
    public function touch(string $scope): void
    {
        // Without a cache the value still differs on every request, so no client keeps an old text.
        $this->revisions[$scope] = bin2hex(random_bytes(8));
        try {
            $this->host->cache()->put("i18n:rev:{$scope}", $this->revisions[$scope]);
        } catch (\Throwable) {
            // Nothing old can be served without a cache.
        }
    }

    /** @return list<OverrideLayer> */
    public function layers(string $module): array
    {
        try {
            $layers = $this->host->layers();
        } catch (\Throwable) {
            return [];
        }

        return array_values(array_filter($layers, fn (OverrideLayer $l): bool => !$l->publicOnly || $this->isEditableByAcademy($module)));
    }

    /** Where a change is saved: the strongest layer, even when it does not apply to the module (the caller rejects it). */
    public function writableLayer(): OverrideLayer
    {
        $layers = $this->host->layers();

        return $layers[array_key_last($layers) ?? 0] ?? throw I18nException::invalid('Texts cannot be saved here.');
    }

    /** @return array<string, string> */
    private function overrides(OverrideLayer $layer, string $locale, string $module): array
    {
        try {
            $key = "i18n:{$layer->scope}:{$locale}:{$module}:{$this->revision($layer)}";
            $cached = $this->cached($key);
            if (is_array($cached)) {
                return $cached;
            }
            $messages = ($layer->store)()?->messages($locale, $module);
            if ($messages === null) {
                return [];
            }
            $this->remember($key, $messages);

            return $messages;
        } catch (\Throwable) {
            return [];
        }
    }

    private function revision(OverrideLayer $layer): string
    {
        if (!isset($this->revisions[$layer->scope])) {
            $revision = $this->cached("i18n:rev:{$layer->scope}");
            is_string($revision) ? $this->revisions[$layer->scope] = $revision : $this->touch($layer->scope);
        }

        return $this->revisions[$layer->scope];
    }

    private function cached(string $key): mixed
    {
        try {
            return $this->host->cache()->get($key);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string, string> $messages */
    private function remember(string $key, array $messages): void
    {
        try {
            $this->host->cache()->put($key, $messages);
        } catch (\Throwable) {
            // The next request reads the database again.
        }
    }
}
