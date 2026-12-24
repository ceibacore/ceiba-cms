<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\Repository\LanguageRepositoryInterface;
use CeibaCms\Page\Domain\Repository\PageVersionReader;

/** Which languages and addresses a page may take: an active language, one page per address and language, no `en/…`. */
final class PageAddressRules
{
    public function __construct(
        private readonly PageVersionReader $pages,
        private readonly LocaleDirectory $directory,
        private readonly ?LanguageRepositoryInterface $languages = null,
    ) {}

    public function defaultLocale(): string
    {
        return $this->directory->default();
    }

    public function assertLocale(mixed $locale): string
    {
        if (!LocaleCode::valid($locale) || !in_array($locale, $this->directory->codes(), true)) {
            throw InvalidPageVersion::unknownLocale();
        }

        return $locale;
    }

    /** @param string|null $pageId the page that is being changed, which may keep its own address */
    public function assertAddress(string $slug, string $locale, ?string $pageId = null): void
    {
        if ($this->isLanguagePath($slug)) {
            throw InvalidPageVersion::reservedAddress($slug);
        }
        if (!$this->isFree($slug, $locale, $pageId)) {
            throw InvalidPageVersion::addressTaken($slug, $locale);
        }
    }

    public function isFree(string $slug, string $locale, ?string $pageId = null): bool
    {
        $owner = $this->pages->ownerOfAddress($slug, $locale);

        return $owner === null || $owner === $pageId;
    }

    /** `en` and `en/prices` belong to the English version of the site, even while English is not active. */
    public function isLanguagePath(string $path): bool
    {
        return in_array(explode('/', trim($path, '/'))[0], $this->codes(), true);
    }

    /** @return list<string> every language of the site, active or not */
    private function codes(): array
    {
        try {
            $codes = array_column($this->languages?->all() ?? [], 'code');
        } catch (\Throwable) {
            $codes = [];
        }

        return array_values(array_unique([...$codes, ...$this->directory->codes()]));
    }
}
