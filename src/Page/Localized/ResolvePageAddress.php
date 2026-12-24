<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Page\Domain\Repository\PageRepositoryInterface;
use CeibaCms\Page\Domain\Repository\PageVersionReader;
use CeibaCms\Settings\Domain\Repository\SettingsRepositoryInterface;

/**
 * Which version of which page a public path shows. The language in the path always wins. Without one, the visitor goes to
 * the version in their language when it is published; if it is missing, they see another one, with a notice.
 */
final class ResolvePageAddress
{
    public function __construct(
        private readonly PageVersionReader $versions,
        private readonly PageRepositoryInterface $pages,
        private readonly LocaleDirectory $directory,
        private readonly ?SettingsRepositoryInterface $settings = null,
    ) {}

    /**
     * @param string $preferred the visitor's language, already resolved to an active one
     * @param bool $servesHome whether the host shows the CMS home at `/`
     */
    public function execute(string $path, string $preferred, bool $servesHome = true): PageAddress
    {
        $locales = $this->directory->codes();
        $default = $this->directory->default();
        if (count($locales) === 1) {
            return $this->single($path, $default, $servesHome);
        }
        $map = new VersionMap($this->versions->publishedIndex(), $locales, $default, $servesHome);
        [$prefix, $slug] = $map->split($path);
        $bare = '/' . $slug;
        $locale = $prefix ?? (in_array($preferred, $locales, true) ? $preferred : $default);
        $group = $slug === '' ? $map->home() : $map->groupOf($slug, $locale);
        if ($group === null) {
            // The default language has one address, without its prefix, for the listings and the host's own home too.
            return $prefix === $default ? PageAddress::redirect($map, $default, $bare, $bare, 301) : PageAddress::other($map, $locale, $bare);
        }
        $versions = $map->versions($group);
        if ($prefix === $default) {
            return PageAddress::redirect($map, $default, $bare, isset($versions[$default]) ? $map->address($versions[$default]) : $bare, 301);
        }
        $wanted = $versions[$locale] ?? null;
        if ($wanted !== null) {
            $address = $map->address($wanted);
            // The home also answers at its own slug (/home); its canonical address is the root.
            return $address === $map->path($prefix ?? $default, $slug) || ($slug === $wanted['slug'] && $wanted['locale'] === ($prefix ?? $default))
                ? $this->show($map, $locale, $bare, $slug === '', $wanted, false)
                : PageAddress::redirect($map, $locale, $bare, $address);
        }
        $shown = array_values($versions)[0];
        $mode = MissingLocaleMode::choose($shown['mode'], $this->siteMode());
        if ($mode === MissingLocaleMode::NOT_FOUND) {
            return PageAddress::notFound($map, $locale, $bare);
        }

        return $this->show($map, $locale, $bare, $slug === '', $shown, $mode !== MissingLocaleMode::SILENT);
    }

    /** @param array<string, mixed> $version */
    private function show(VersionMap $map, string $locale, string $path, bool $isHome, array $version, bool $notice): PageAddress
    {
        $page = $this->pages->findById($version['id']);
        if ($page === null || ($page['status'] ?? '') !== 'published') {
            return PageAddress::notFound($map, $locale, $path); // withdrawn while it was being resolved
        }
        $page['version_ids'] = array_values(array_column($map->versions($version['group']), 'id'));

        return PageAddress::page($map, $locale, $path, $isHome, $page, $notice, $map->addresses($version['group']));
    }

    /** A site with one language: one query for the page, as before, and no index. */
    private function single(string $path, string $locale, bool $servesHome): PageAddress
    {
        $slug = trim($path, '/');
        $page = null;
        foreach ($slug !== '' ? [$slug] : ($servesHome ? VersionMap::HOME_SLUGS : []) as $candidate) {
            $page ??= $this->versions->findPublishedVersion($candidate, $locale);
        }
        $map = new VersionMap([], [$locale], $locale, $servesHome);
        if ($page === null) {
            return PageAddress::other($map, $locale, '/' . $slug);
        }

        return PageAddress::page($map, $locale, '/' . $slug, $slug === '', $page, false,
            [$locale => $slug === '' || ($servesHome && $this->isHomeSlug($slug, $locale)) ? '/' : '/' . $slug]);
    }

    /** `/home` is the home, and so is `/inicio` when no page takes `/home`. */
    private function isHomeSlug(string $slug, string $locale): bool
    {
        $position = array_search($slug, VersionMap::HOME_SLUGS, true);
        foreach ($position === false ? [] : array_slice(VersionMap::HOME_SLUGS, 0, $position) as $before) {
            if ($this->versions->findPublishedVersion($before, $locale) !== null) {
                return false;
            }
        }

        return $position !== false;
    }

    private function siteMode(): ?string
    {
        try {
            return $this->settings?->get(MissingLocaleMode::SETTING);
        } catch (\Throwable) {
            return null;
        }
    }
}
