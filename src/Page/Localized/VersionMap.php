<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

/**
 * Published pages of the active languages and their public addresses: the default language has no prefix, the others do
 * (`/prices`, `/en/pricing`). A page with a home slug lives at `/` and `/en` when the host serves the CMS home there.
 */
final class VersionMap
{
    public const HOME_SLUGS = ['home', 'inicio', 'index'];

    /** @var array<string, array<string, array<string, mixed>>> group => language => row */
    private array $groups = [];
    /** @var array<string, array<string, string>> slug => language => group */
    private array $slugs = [];
    private ?string $home = null;

    /**
     * @param list<array<string, mixed>> $index PageVersionReader::publishedIndex()
     * @param list<string> $locales active languages
     */
    public function __construct(array $index, public readonly array $locales, public readonly string $default, bool $servesHome)
    {
        foreach ($index as $row) {
            if (in_array($row['locale'], $locales, true)) {
                $this->groups[$row['group']][$row['locale']] = $row;
                $this->slugs[$row['slug']][$row['locale']] = $row['group'];
            }
        }
        foreach ($servesHome ? self::HOME_SLUGS : [] as $slug) {
            $this->home ??= $this->groupOf($slug, $default);
        }
    }

    public function home(): ?string
    {
        return $this->home;
    }

    /** Group of an address: the wanted language first, then the default one, then the order of the codes. */
    public function groupOf(string $slug, string $locale): ?string
    {
        $found = $this->slugs[$slug] ?? [];
        ksort($found);

        return $found[$locale] ?? $found[$this->default] ?? (array_values($found)[0] ?? null);
    }

    /** @return array<string, array<string, mixed>> language => row, the default language first */
    public function versions(string $group): array
    {
        $versions = $this->groups[$group] ?? [];
        ksort($versions);

        return isset($versions[$this->default]) ? [$this->default => $versions[$this->default]] + $versions : $versions;
    }

    /** @return list<string> groups with a published version */
    public function groups(): array
    {
        return array_map('strval', array_keys($this->groups));
    }

    /** @param array<string, mixed> $version */
    public function address(array $version): string
    {
        return $this->path($version['locale'], $version['group'] === $this->home ? '' : $version['slug']);
    }

    /** Public path of a slug (or of the home, '') in a language. */
    public function path(string $locale, string $slug): string
    {
        $path = ($locale === $this->default ? '' : '/' . $locale) . ($slug === '' ? '' : '/' . $slug);

        return $path === '' ? '/' : $path;
    }

    /** @return array<string, string> language => address, of the published versions */
    public function addresses(string $group): array
    {
        return array_map($this->address(...), $this->versions($group));
    }

    /** `/en/pricing` → ['en', 'pricing']; no active language in front → [null, 'pricing']. @return array{0: ?string, 1: string} */
    public function split(string $path): array
    {
        $path = trim($path, '/');
        [$first, $rest] = array_pad(explode('/', $path, 2), 2, '');

        return in_array($first, $this->locales, true) ? [$first, trim($rest, '/')] : [null, $path];
    }
}
