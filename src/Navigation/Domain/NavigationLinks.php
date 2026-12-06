<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Domain;

/**
 * Where a link goes, as an href: CMS pages stay site-relative for the website and become absolute for Moodle; Moodle
 * areas need the academy's Moodle address, which only the host knows. The store is the academy's /marketplace.
 */
final class NavigationLinks
{
    public function __construct(private readonly string $siteUrl, private readonly string $moodleUrl) {}

    public function href(array $link, bool $absolute): string
    {
        $moodle = rtrim($this->moodleUrl, '/');

        return match ($link['kind']) {
            'page' => $absolute ? rtrim($this->siteUrl, '/') . $link['value'] : $link['value'],
            'moodle' => match (true) {
                $link['value'] === 'home' => $moodle . '/',
                $link['value'] === 'courses' => $moodle . '/course/index.php',
                $link['value'] === 'my' => $moodle . '/my/',
                $link['value'] === 'calendar' => $moodle . '/calendar/view.php?view=month',
                default => $moodle . '/course/index.php?categoryid=' . substr($link['value'], 9),
            },
            'url' => $link['value'],
            'store' => ($absolute ? rtrim($this->siteUrl, '/') : '') . '/marketplace',
            default => '#',
        };
    }

    /**
     * The document with an `href` on every link (site-relative pages unless $absolute).
     *
     * @return array<string, mixed>
     */
    public function resolve(array $doc, bool $absolute): array
    {
        $item = function (array $it) use (&$item, $absolute): array {
            $it['href'] = $this->href($it['link'], $absolute);
            $it['children'] = array_map($item, $it['children']);
            return $it;
        };
        $doc['main'] = array_map($item, $doc['main']);
        foreach ($doc['footer']['columns'] as $c => $column) {
            $doc['footer']['columns'][$c]['items'] = array_map($item, $column['items']);
        }
        return $doc;
    }
}
