<?php
declare(strict_types=1);

namespace CeibaCms\Support\Translation;

use Illuminate\Translation\FileLoader;
use Illuminate\Support\Facades\Cache;
use CeibaCms\Localization\Domain\Repository\TranslationRepositoryInterface;

class DatabaseTranslationLoader extends FileLoader
{
    /**
     * @var TranslationRepositoryInterface|null
     */
    protected ?TranslationRepositoryInterface $translationRepo = null;

    /**
     * Resolves the repository on every load (see TranslationRepositoryResolver); used when no fixed one is set.
     *
     * @var (callable(): ?TranslationRepositoryInterface)|null
     */
    protected $translationRepoResolver = null;

    public function setTranslationRepository(TranslationRepositoryInterface $translationRepo): void
    {
        $this->translationRepo = $translationRepo;
    }

    /**
     * @param callable(): ?TranslationRepositoryInterface $resolver
     */
    public function setTranslationRepositoryResolver(callable $resolver): void
    {
        $this->translationRepoResolver = $resolver;
    }

    /**
     * Load the messages for the given locale.
     *
     * @param  string  $locale
     * @param  string  $group
     * @param  string  $namespace
     * @return array
     */
    public function load($locale, $group, $namespace = null)
    {
        // 1. Load from static files
        $fileTranslations = parent::load($locale, $group, $namespace);

        // We only override for default namespace
        if ($namespace !== null && $namespace !== '*') {
            return $fileTranslations;
        }

        // If no repository is available, return file translations
        $repository = $this->translationRepository();
        if ($repository === null) {
            return $fileTranslations;
        }

        // 2. Fetch from DB (cached indefinitely)
        $cacheKey = "locale.translations.{$locale}.{$group}";

        try {
            $dbTranslations = Cache::rememberForever($cacheKey, function () use ($repository, $locale, $group) {
                return $repository->getTranslationsByLocaleAndGroup($locale, $group);
            });
        } catch (\Throwable) {
            return $fileTranslations;
        }

        // 3. Merge (DB values override static file values)
        return array_merge($fileTranslations, is_array($dbTranslations) ? $dbTranslations : []);
    }

    protected function translationRepository(): ?TranslationRepositoryInterface
    {
        if ($this->translationRepo !== null) {
            return $this->translationRepo;
        }
        if ($this->translationRepoResolver === null) {
            return null;
        }

        try {
            return ($this->translationRepoResolver)();
        } catch (\Throwable) {
            return null; // CMS not configured yet: fall back to the static files
        }
    }
}
