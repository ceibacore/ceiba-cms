<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaDB;

/** Pages of the panel, one entry per group with all its versions. Site parts are not pages and never appear. */
final class ListPageGroups
{
    private const STATUSES = ['draft', 'published', 'archived'];

    public function __construct(private readonly CeibaDB $db, private readonly LocaleDirectory $directory) {}

    /**
     * @param array{status?: ?string, search?: ?string, locale?: ?string, missing?: ?string} $filters `locale`: groups with that
     *   language; `missing`: groups without it
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function execute(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $status = in_array($filters['status'] ?? null, self::STATUSES, true) ? $filters['status'] : null;
        $groups = [];
        foreach ($this->groups() as $rows) {
            $locales = array_column($rows, 'locale');
            $matches = array_filter($rows, static fn (array $row): bool => ($status === null || $row['status'] === $status)
                && ($search === '' || str_contains(mb_strtolower($row['title'] . "\n" . $row['slug']), $search)));
            if ($matches !== [] && (empty($filters['locale']) || in_array($filters['locale'], $locales, true))
                && (empty($filters['missing']) || !in_array($filters['missing'], $locales, true))) {
                $groups[] = $rows;
            }
        }
        usort($groups, static fn (array $a, array $b): int => max(array_column($b, 'created_at')) <=> max(array_column($a, 'created_at'))
            ?: strcmp((string) $a[0]['id'], (string) $b[0]['id']));

        return ['items' => array_map($this->item(...), array_slice($groups, (max(1, $page) - 1) * $perPage, $perPage)), 'total' => count($groups)];
    }

    /** @return array{total: int, published: int, draft: int} pages, each one with its versions counted once */
    public function counts(): array
    {
        $groups = $this->groups();
        $with = static fn (string $status): int => count(array_filter($groups,
            static fn (array $rows): bool => in_array($status, array_column($rows, 'status'), true)));

        return ['total' => count($groups), 'published' => $with('published'), 'draft' => $with('draft')];
    }

    /** The version in the default language, or the first one, stands for the group. @param list<array<string, mixed>> $rows @return array<string, mixed> */
    private function item(array $rows): array
    {
        $default = $this->directory->default();
        $main = array_values(array_filter($rows, static fn (array $row): bool => $row['locale'] === $default))[0] ?? $rows[0];
        $pending = array_column($rows, 'pending', 'id');

        return array_diff_key($main, ['pending' => 1]) + [
            'has_unpublished_changes' => (bool) $main['pending'],
            'versions' => array_map(static fn (array $version): array => $version + ['has_unpublished_changes' => (bool) $pending[$version['id']]],
                ManagePageVersions::describe($rows, $default)),
            'missing_locales' => array_values(array_diff($this->directory->codes(), array_column($rows, 'locale'))),
        ];
    }

    /** @return array<string, list<array<string, mixed>>> */
    private function groups(): array
    {
        $p = $this->db->getPrefix();
        $groups = [];
        foreach ($this->db->pdo()->query("SELECT p.id, p.title, p.slug, p.locale, p.translation_group, p.template, p.status, p.published_at,
                p.created_at, p.updated_at,
                CASE WHEN h.draft_revision_id IS NOT NULL AND (h.published_revision_id IS NULL OR h.draft_revision_id <> h.published_revision_id)
                    THEN 1 ELSE 0 END AS pending
            FROM `{$p}pages` p LEFT JOIN `{$p}page_revision_heads` h ON h.page_id = p.id
            WHERE p.kind = 'page' ORDER BY p.locale, p.id")->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $groups[(string) $row['translation_group']][] = $row;
        }

        return $groups;
    }
}
