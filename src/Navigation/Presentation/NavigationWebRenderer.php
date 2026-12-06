<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Presentation;

use CeibaCms\Menu\Domain\SafeMenuUrl;
use CeibaCms\Navigation\Domain\NavigationIcons;

/**
 * Draws the published navigation on the website (Bootstrap 5): the main menu for the site_menu component (slug
 * `main`) and the footer link columns (slug `footer`). Moodle-only links and those hidden for this visitor are left
 * out; every text is escaped and every href passes the safe-URL rule again. Footer links take the footer's text colour
 * (text-reset), so they read on the default dark layout footer and on light ones.
 */
final class NavigationWebRenderer
{
    public function __construct(private readonly string $locale, private readonly bool $hasSession) {}

    public function main(array $doc): string
    {
        $items = '';
        foreach ($this->visible($doc['main']) as $item) {
            $children = $this->visible($item['children']);
            if ($children === []) {
                $items .= '<li class="nav-item">' . $this->link($item, 'nav-link') . '</li>';
                continue;
            }
            $sub = implode('', array_map(fn (array $c) => '<li>' . $this->link($c, 'dropdown-item') . '</li>', $children));
            $items .= '<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" role="button" '
                . 'data-bs-toggle="dropdown" aria-expanded="false">' . $this->label($item) . '</a>'
                . '<ul class="dropdown-menu">' . $sub . '</ul></li>';
        }
        return $items === '' ? '' : '<ul class="navbar-nav">' . $items . '</ul>';
    }

    public function footer(array $doc): string
    {
        $f = $doc['footer'];
        $cols = '';
        foreach ($f['columns'] as $column) {
            $links = implode('', array_map(fn (array $i) => '<li>' . $this->link($i, 'cms-footer-link text-reset') . '</li>',
                $this->visible($column['items'])));
            if ($links === '') {
                continue; // A column whose links are all hidden for this visitor (e.g. "My account" for a guest).
            }
            $cols .= '<div class="col-6 col-md"><h2 class="h6 cms-footer-title">' . $this->e($this->text($column['title']))
                . '</h2><ul class="list-unstyled">' . $links . '</ul></div>';
        }
        $socials = implode(' ', array_map(fn (array $s) => '<a class="cms-footer-social text-reset" href="' . $this->e($s['url'])
            . '" rel="noopener" target="_blank" aria-label="' . $this->e(ucfirst($s['network'])) . '"><i class="bi bi-'
            . $this->e($s['network'] === 'x' ? 'twitter-x' : $s['network']) . '" aria-hidden="true"></i></a>', $f['socials']));
        $contact = array_filter([
            $f['contact']['email'] !== '' ? '<a class="text-reset" href="mailto:' . $this->e($f['contact']['email']) . '">' . $this->e($f['contact']['email']) . '</a>' : '',
            $f['contact']['phone'] !== '' ? '<a class="text-reset" href="tel:' . $this->e(preg_replace('/[^+0-9]/', '', $f['contact']['phone'])) . '">' . $this->e($f['contact']['phone']) . '</a>' : '',
            $this->e($f['contact']['address']),
        ]);
        $copyright = str_replace('{year}', date('Y'), $f['copyright']);

        if ($cols === '' && $contact === [] && $socials === '' && $f['legal'] === '' && $copyright === '') {
            return '';
        }
        return '<div class="cms-footer-links mb-3">'
            . ($cols !== '' ? '<div class="row g-4">' . $cols . '</div>' : '')
            . ($contact !== [] || $socials !== '' ? '<div class="cms-footer-meta d-flex flex-wrap justify-content-between gap-3">'
                . '<span>' . implode(' · ', $contact) . '</span><span>' . $socials . '</span></div>' : '')
            . ($f['legal'] !== '' ? '<p class="cms-footer-legal small">' . nl2br($this->e($f['legal'])) . '</p>' : '')
            . ($copyright !== '' ? '<p class="cms-footer-copyright small">' . $this->e($copyright) . '</p>' : '')
            . '</div>';
    }

    /** @return list<array<string, mixed>> */
    private function visible(array $items): array
    {
        return array_values(array_filter($items, fn (array $i) => $i['scope'] !== 'moodle'
            && ($i['visibility'] === 'all' || ($i['visibility'] === 'auth') === $this->hasSession)));
    }

    private function link(array $item, string $class): string
    {
        $href = SafeMenuUrl::sanitize($item['href'] ?? '#');
        $target = $item['newTab'] ? ' target="_blank" rel="noopener"' : '';
        return '<a class="' . $class . '" href="' . $this->e($href) . '"' . $target . '>' . $this->label($item) . '</a>';
    }

    private function label(array $item): string
    {
        $icon = NavigationIcons::web($item['icon']);
        return ($icon !== '' ? '<i class="bi ' . $icon . ' me-1" aria-hidden="true"></i>' : '') . $this->e($this->text($item['labels']));
    }

    /** @param array{es: string, en: string} $labels */
    private function text(array $labels): string
    {
        return $this->locale === 'en' && $labels['en'] !== '' ? $labels['en'] : $labels['es'];
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
