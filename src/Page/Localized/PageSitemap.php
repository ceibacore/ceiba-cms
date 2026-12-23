<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Page\Domain\Repository\PageVersionReader;

/** Published pages for the host's sitemap and for the lists where a person picks one. */
final class PageSitemap
{
    public function __construct(private readonly PageVersionReader $pages, private readonly LocaleDirectory $directory) {}

    /** Every address with the addresses of its other languages. @return list<array{path: string, published_at: ?string, alternates: array<string, string>}> */
    public function entries(bool $servesHome = true): array
    {
        $map = new VersionMap($this->pages->publishedIndex(), $this->directory->codes(), $this->directory->default(), $servesHome);
        $entries = [];
        foreach ($map->groups() as $group) {
            $addresses = $map->addresses($group);
            $alternates = count($addresses) < 2 ? [] : $addresses + ['x-default' => $addresses[$map->default] ?? array_values($addresses)[0]];
            foreach ($map->versions($group) as $locale => $version) {
                $entries[] = ['path' => $addresses[$locale], 'published_at' => $version['published_at'], 'alternates' => $alternates];
            }
        }

        return $entries;
    }

    /**
     * One entry per page whatever its languages, with the address to store in a menu: links take each visitor to their version.
     *
     * @return list<array{title: string, path: string}>
     */
    public function targets(bool $servesHome = true): array
    {
        $map = new VersionMap($this->pages->publishedIndex(), $this->directory->codes(), $this->directory->default(), $servesHome);
        $targets = [];
        foreach ($map->groups() as $group) {
            $main = array_values($map->versions($group))[0];
            $targets[] = ['title' => $main['title'], 'path' => $group === $map->home() ? '/' : '/' . $main['slug']];
        }

        return $targets;
    }
}
