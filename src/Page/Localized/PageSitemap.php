<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Page\Domain\Repository\PageVersionReader;

/** Every published page address for the host's sitemap, with the addresses of its other languages. */
final class PageSitemap
{
    public function __construct(private readonly PageVersionReader $pages, private readonly LocaleDirectory $directory) {}

    /** @return list<array{path: string, published_at: ?string, alternates: array<string, string>}> */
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
}
