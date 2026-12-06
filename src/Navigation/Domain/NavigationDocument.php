<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Domain;

/**
 * The site navigation (plan academia pública AP-10, version 1): the main menu (≤8 links, dropdowns one level deep
 * with ≤10 links) and the footer, shared by the CMS website and Moodle. Unknown keys are dropped; anything invalid
 * is refused with its path, never silently fixed.
 */
final class NavigationDocument
{
    public const VERSION = 1;
    public const MAX_MAIN = 8;
    public const MAX_CHILDREN = 10;

    /**
     * @param mixed $raw decoded JSON
     * @return array{v: int, main: list<array<string, mixed>>, footer: array<string, mixed>}
     */
    public static function normalize(mixed $raw): array
    {
        if (!is_array($raw) || ($raw['v'] ?? null) !== self::VERSION) {
            throw new InvalidNavigation('v', 'UNSUPPORTED_VERSION');
        }
        $main = [];
        foreach (is_array($raw['main'] ?? null) ? array_values($raw['main']) : [] as $i => $item) {
            $main[] = NavigationItem::normalize($item, "main.{$i}", self::MAX_CHILDREN);
        }
        if (count($main) > self::MAX_MAIN) {
            throw new InvalidNavigation('main', 'TOO_MANY');
        }
        $doc = ['v' => self::VERSION, 'main' => $main, 'footer' => NavigationFooter::normalize($raw['footer'] ?? [])];
        self::assertUniqueIds($doc);

        return $doc;
    }

    /**
     * A new academy's navigation: home, the Moodle catalogue, the store and, signed in, the learner's courses; and the
     * footer template (plan-identidad-academia ID-06) the owner edits in Navigation like any other item. Contact,
     * legal text and copyright start empty: the host fills the owner's email, and an empty copyright draws
     * "© {year} {academy}".
     */
    public static function defaults(): array
    {
        $item = fn (string $id, string $es, string $en, string $kind, string $value, string $icon, string $visibility = 'all') => [
            'id' => $id, 'labels' => ['es' => $es, 'en' => $en], 'link' => ['kind' => $kind, 'value' => $value],
            'icon' => $icon, 'visibility' => $visibility, 'scope' => 'both', 'newTab' => false, 'children' => [],
        ];

        return self::normalize(['v' => self::VERSION, 'main' => [
            $item('home', 'Inicio', 'Home', 'page', '/', 'home'),
            $item('courses', 'Cursos', 'Courses', 'moodle', 'courses', 'courses'),
            $item('store', 'Tienda', 'Store', 'store', '', 'cart'),
            $item('my', 'Mis cursos', 'My courses', 'moodle', 'my', 'graduation', 'auth'),
        ], 'footer' => [
            'columns' => [
                ['id' => 'footer-academy', 'title' => ['es' => 'Academia', 'en' => 'Academy'], 'items' => [
                    $item('footer-home', 'Inicio', 'Home', 'page', '/', 'home'),
                    $item('footer-courses', 'Cursos', 'Courses', 'moodle', 'courses', 'courses'),
                    $item('footer-store', 'Tienda', 'Store', 'store', '', 'cart'),
                ]],
                ['id' => 'footer-account', 'title' => ['es' => 'Mi cuenta', 'en' => 'My account'], 'items' => [
                    $item('footer-my', 'Mis cursos', 'My courses', 'moodle', 'my', 'graduation', 'auth'),
                    $item('footer-calendar', 'Calendario', 'Calendar', 'moodle', 'calendar', 'calendar', 'auth'),
                ]],
            ],
        ]]);
    }

    private static function assertUniqueIds(array $doc): void
    {
        $seen = [];
        $walk = function (array $items, string $path) use (&$walk, &$seen): void {
            foreach ($items as $i => $item) {
                if (isset($seen[$item['id']])) {
                    throw new InvalidNavigation("{$path}.{$i}.id", 'DUPLICATE_ID');
                }
                $seen[$item['id']] = true;
                $walk($item['children'] ?? [], "{$path}.{$i}.children");
            }
        };
        $walk($doc['main'], 'main');
        foreach ($doc['footer']['columns'] as $c => $column) {
            $walk($column['items'], "footer.columns.{$c}.items");
        }
    }
}
