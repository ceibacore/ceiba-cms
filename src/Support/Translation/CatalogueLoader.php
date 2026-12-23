<?php
declare(strict_types=1);

namespace CeibaCms\Support\Translation;

use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\Messages;
use CeibaCms\Localization\Domain\ModuleName;
use CeibaCms\Localization\Infrastructure\FileCatalogueSource;
use CeibaCms\Localization\Localization;
use Illuminate\Translation\FileLoader;

/** Laravel's loader over the Ceiba catalogue: __() and trans() read the same texts as Svelte and the REST API. */
class CatalogueLoader extends FileLoader
{
    /** @var (\Closure(): Localization)|null resolved on every load: a worker or a test never reads a previous request */
    private ?\Closure $localization = null;

    /** @param \Closure(): Localization $resolver */
    public function resolveWith(\Closure $resolver): void
    {
        $this->localization = $resolver;
    }

    /**
     * @param string $locale
     * @param string $group
     * @param string|null $namespace
     * @return array<array-key, mixed>
     */
    public function load($locale, $group, $namespace = null)
    {
        $lines = parent::load($locale, $group, $namespace);
        if (($namespace !== null && $namespace !== '*') || !LocaleCode::valid($locale) || !ModuleName::valid($group)) {
            return $lines; // packages, the JSON files ("*") and anything that is not a module stay Laravel's
        }
        if (LocaleCode::base($locale) !== $locale) {
            $lines = array_replace_recursive($this->load(LocaleCode::base($locale), $group, $namespace), $lines);
        }

        return array_replace_recursive($lines, $this->catalogue($locale, $group));
    }

    /** @return array<array-key, mixed> */
    private function catalogue(string $locale, string $group): array
    {
        try {
            $own = $this->localization === null ? null : ($this->localization)()->catalogue->own($locale, $group);
        } catch (\Throwable) {
            $own = null; // the CMS is not configured yet: its files answer
        }

        return Messages::nest($own ?? (new FileCatalogueSource([FileCatalogueSource::cmsPath(), ...$this->paths]))->messages($locale, $group));
    }
}
