<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\DataSource\Application\ContentRoutes;

/**
 * Internal links of a drawn page, taken to the language being read: menus, navigation, buttons and texts alike. Only an
 * exact path of a published page, of the home or of a data source changes. An address that already names a language is
 * the author's choice, and external links, files and host routes (`/marketplace`) are never touched.
 */
final class LocalizedLinks
{
    /** Blocks that are skipped whole, then opening <a> tags. Possessive quantifiers: no backtracking on broken HTML. */
    private const TAGS = '~<!--.*?-->|<(script|style|textarea|template)\b.*?</\1\s*>|<a\s(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>~is';
    private const HREF = '~(\shref\s*=\s*)("|\')(/(?!/)[^"\']*+)\2~i';
    /** Marks links that already name their language: the switcher and the notice. */
    public const MARK = 'data-cms-lang';

    public function __construct(private readonly VersionMap $map, private readonly string $locale, private readonly ?ContentRoutes $routes = null) {}

    public function apply(string $html): string
    {
        return preg_replace_callback(self::TAGS, function (array $tag): string {
            if (strncasecmp($tag[0], '<a', 2) !== 0 || str_contains($tag[0], self::MARK)) {
                return $tag[0];
            }

            return preg_replace_callback(self::HREF, fn (array $m): string => $m[1] . $m[2]
                . htmlspecialchars($this->url(html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8')), ENT_QUOTES, 'UTF-8') . $m[2], $tag[0], 1) ?? $tag[0];
        }, $html) ?? $html;
    }

    /** `/prices?plan=1#top` → `/en/pricing?plan=1#top`. */
    public function url(string $url): string
    {
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return $url;
        }
        $end = strcspn($url, '?#');
        $path = $this->path(substr($url, 0, $end));

        return $path === null ? $url : $path . substr($url, $end);
    }

    /** null: not an address of the CMS, or it already has its language. */
    private function path(string $path): ?string
    {
        [$prefix, $slug] = $this->map->split($path);
        if ($prefix !== null) {
            return null;
        }
        $group = $slug === '' ? $this->map->home() : $this->map->groupOf($slug, $this->map->default);
        if ($group !== null) {
            $version = $this->map->versions($group)[$this->locale] ?? null;

            // Without a version, the address in this language still answers, with the notice and these menus.
            return $version !== null ? $this->map->address($version) : $this->map->path($this->locale, $slug);
        }

        return $slug !== '' && $this->locale !== $this->map->default && $this->routes?->match('/' . $slug) !== null
            ? $this->map->path($this->locale, $slug) : null;
    }
}
