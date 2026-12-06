<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Application;

use CeibaCms\Navigation\Domain\NavigationIcons;

/**
 * The navigation as Moodle reads it (theme_ceiba navjson / footerjson, version 1): absolute URLs, only links shown in
 * Moodle (scope both|moodle), Font Awesome icon classes. Built from a document resolved with absolute links.
 */
final class ExportNavigation
{
    /** @return array{nav: array, footer: array} */
    public static function forMoodle(array $resolved): array
    {
        $columns = [];
        foreach ($resolved['footer']['columns'] as $column) {
            $columns[] = ['title' => $column['title'], 'items' => self::items($column['items'])];
        }
        $footer = $resolved['footer'];

        return [
            'nav' => ['v' => 1, 'items' => self::items($resolved['main'])],
            'footer' => ['v' => 1, 'columns' => $columns, 'socials' => $footer['socials'], 'contact' => $footer['contact'],
                'legal' => $footer['legal'], 'copyright' => $footer['copyright']],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function items(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if ($item['scope'] === 'cms') {
                continue;
            }
            $children = self::items($item['children']);
            if ($item['link']['kind'] === 'none' && $children === []) {
                continue; // A dropdown whose links are all web-only.
            }
            $out[] = [
                'label' => $item['labels'], 'url' => $item['link']['kind'] === 'none' ? '' : $item['href'],
                'icon' => NavigationIcons::moodle($item['icon']), 'visibility' => $item['visibility'],
                'newTab' => $item['newTab'], 'children' => $children,
            ];
        }
        return $out;
    }
}
