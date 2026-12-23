<?php

declare(strict_types=1);

namespace CeibaCms\SitePart\Infrastructure;

use CeibaCms\PageBuilder\Application\GetDefaultLayout;
use CeibaCms\PageBuilder\Application\GetLayoutById;

/** Public page contexts for the current site, using the same layout fallback as public rendering. */
final class PublishedPageContexts
{
    public function __construct(private readonly \CeibaDB $db, private readonly string $siteId,
        private readonly GetLayoutById $layouts, private readonly GetDefaultLayout $defaultLayout) {}

    /** @return list<array{path: string, pageId: string, layoutId: ?string, isHome: bool, versionIds: list<string>}> the path has no language prefix, like the rules */
    public function list(): array
    {
        $p = $this->db->getPrefix();
        $query = $this->db->pdo()->prepare("SELECT p.id, p.slug, p.layout_id, p.translation_group FROM {$p}pages p
            WHERE p.kind = 'page' AND p.status = 'published' AND p.deleted_at IS NULL
            AND EXISTS (SELECT 1 FROM {$p}page_revisions r WHERE r.page_id = p.id AND r.site_id = ?)
            ORDER BY p.slug, p.id");
        $query->execute([$this->siteId]);
        $rows = $query->fetchAll(\PDO::FETCH_ASSOC);
        $defaultId = $this->defaultLayout->execute()?->id;
        $versions = [];
        foreach ($rows as $row) {
            $versions[$row['translation_group']][] = (string) $row['id'];
        }
        $groups = $bySlug = [];
        $contexts = [];
        foreach ($rows as $row) {
            $layout = !empty($row['layout_id']) ? $this->layouts->execute((string) $row['layout_id']) : null;
            $entry = ['path' => '/' . ltrim((string) $row['slug'], '/'), 'pageId' => (string) $row['id'],
                'layoutId' => $layout?->id ?? $defaultId, 'isHome' => false, 'versionIds' => $versions[$row['translation_group']]];
            $contexts[] = $entry;
            $bySlug[$row['slug']][] = $row['translation_group'];
            $groups[$row['translation_group']][] = $entry;
        }
        foreach (['home', 'inicio', 'index'] as $slug) {
            if (isset($bySlug[$slug])) {
                foreach (array_unique($bySlug[$slug]) as $group) {
                    foreach ($groups[$group] as $entry) {
                        $contexts[] = [...$entry, 'path' => '/', 'isHome' => true]; // each version is the home of its language
                    }
                }
                break;
            }
        }
        return $contexts;
    }
}
