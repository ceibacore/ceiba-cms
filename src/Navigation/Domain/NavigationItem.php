<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Domain;

use CeibaCms\Menu\Domain\SafeMenuUrl;

/**
 * One navigation link: labels per language, where it goes (CMS page, Moodle area, safe URL, or nothing for a
 * dropdown), icon from the closed list, who sees it and on which site.
 */
final class NavigationItem
{
    public const MOODLE_AREAS = ['home', 'courses', 'my', 'calendar'];
    private const ID = '/^[A-Za-z0-9_-]{1,40}$/';
    private const PAGE = '~^/(?!/)[A-Za-z0-9/_.\-]{0,200}$~';

    /**
     * @param mixed $raw decoded JSON
     * @param int $childLimit how many children it may have (0: none)
     * @return array<string, mixed>
     */
    public static function normalize(mixed $raw, string $path, int $childLimit): array
    {
        if (!is_array($raw)) {
            throw new InvalidNavigation($path, 'NOT_AN_OBJECT');
        }
        $id = (string) ($raw['id'] ?? '');
        if (!preg_match(self::ID, $id)) {
            throw new InvalidNavigation("{$path}.id", 'INVALID_ID');
        }
        $children = [];
        foreach (is_array($raw['children'] ?? null) ? array_values($raw['children']) : [] as $i => $child) {
            if ($childLimit === 0) {
                throw new InvalidNavigation("{$path}.children", 'TOO_DEEP');
            }
            $children[] = self::normalize($child, "{$path}.children.{$i}", 0);
        }
        if (count($children) > $childLimit) {
            throw new InvalidNavigation("{$path}.children", 'TOO_MANY');
        }
        $icon = (string) ($raw['icon'] ?? '');
        if ($icon !== '' && !NavigationIcons::has($icon)) {
            throw new InvalidNavigation("{$path}.icon", 'UNKNOWN_ICON');
        }

        return [
            'id' => $id,
            'labels' => self::labels($raw['labels'] ?? null, "{$path}.labels", 60),
            'link' => self::link($raw['link'] ?? null, "{$path}.link", $children !== []),
            'icon' => $icon,
            'visibility' => self::oneOf($raw['visibility'] ?? 'all', ['all', 'guest', 'auth'], "{$path}.visibility"),
            'scope' => self::oneOf($raw['scope'] ?? 'both', ['both', 'cms', 'moodle'], "{$path}.scope"),
            'newTab' => (bool) ($raw['newTab'] ?? false),
            'children' => $children,
        ];
    }

    /** @return array{es: string, en: string} */
    public static function labels(mixed $raw, string $path, int $max): array
    {
        $es = is_array($raw) ? trim((string) ($raw['es'] ?? '')) : '';
        $en = is_array($raw) ? trim((string) ($raw['en'] ?? '')) : '';
        if ($es === '') {
            throw new InvalidNavigation("{$path}.es", 'REQUIRED');
        }
        if (mb_strlen($es) > $max || mb_strlen($en) > $max) {
            throw new InvalidNavigation($path, 'TOO_LONG');
        }
        return ['es' => $es, 'en' => $en];
    }

    /** @return array{kind: string, value: string} */
    private static function link(mixed $raw, string $path, bool $hasChildren): array
    {
        $kind = is_array($raw) ? (string) ($raw['kind'] ?? '') : '';
        $value = is_array($raw) ? trim((string) ($raw['value'] ?? '')) : '';
        $valid = match ($kind) {
            'page' => (bool) preg_match(self::PAGE, $value),
            'moodle' => in_array($value, self::MOODLE_AREAS, true) || (bool) preg_match('/^category:[1-9]\d{0,9}$/', $value),
            'url' => SafeMenuUrl::isAllowed($value) && strlen($value) <= 500,
            'store' => true,
            'none' => $hasChildren,
            default => false,
        };
        if (!$valid) {
            throw new InvalidNavigation($path, $kind === 'none' ? 'DROPDOWN_NEEDS_CHILDREN' : 'INVALID_LINK');
        }
        return ['kind' => $kind, 'value' => in_array($kind, ['none', 'store'], true) ? '' : $value];
    }

    private static function oneOf(mixed $value, array $allowed, string $path): string
    {
        if (!in_array($value, $allowed, true)) {
            throw new InvalidNavigation($path, 'INVALID_VALUE');
        }
        return $value;
    }
}
