<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

/** Answer to a public path. The host turns it into HTTP; every address in it comes from stored pages, never from the visitor. */
final class PageAddress
{
    public const PAGE = 'page';
    public const REDIRECT = 'redirect';
    public const NOT_FOUND = 'not_found';
    /** Not a page: a listing or record of a data source, the host's own home, or a 404. */
    public const OTHER = 'other';

    /**
     * @param string $locale language of the visitor for menus, parts and notices
     * @param string $path path without the language prefix
     * @param array<string, mixed>|null $page row with its content
     * @param array<string, string> $alternates language => address of each published version
     */
    private function __construct(
        public readonly string $kind,
        public readonly VersionMap $map,
        public readonly string $locale,
        public readonly string $path,
        public readonly bool $isHome = false,
        public readonly ?array $page = null,
        public readonly bool $notice = false,
        public readonly array $alternates = [],
        public readonly ?string $location = null,
        public readonly int $status = 200,
    ) {}

    public static function page(VersionMap $map, string $locale, string $path, bool $isHome, array $page, bool $notice, array $alternates): self
    {
        return new self(self::PAGE, $map, $locale, $path, $isHome, $page, $notice, $alternates);
    }

    public static function redirect(VersionMap $map, string $locale, string $path, string $location, int $status = 302): self
    {
        return new self(self::REDIRECT, $map, $locale, $path, location: $location, status: $status);
    }

    public static function notFound(VersionMap $map, string $locale, string $path): self
    {
        return new self(self::NOT_FOUND, $map, $locale, $path, status: 404);
    }

    public static function other(VersionMap $map, string $locale, string $path): self
    {
        return new self(self::OTHER, $map, $locale, $path, $path === '/');
    }

    /** Language of the content: the shown version's, or the site's default for whatever has a single language. */
    public function contentLocale(): string
    {
        return (string) ($this->page['locale'] ?? '') ?: $this->map->default;
    }

    /** Own address of the version shown, or the address without prefix of a data source page. */
    public function canonical(): string
    {
        return $this->alternates[$this->contentLocale()] ?? $this->path;
    }

    public function isMultilingual(): bool
    {
        return count($this->map->locales) > 1;
    }
}
