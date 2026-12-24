<?php
declare(strict_types=1);

namespace CeibaCms\Page\Infrastructure;

/** The PageVersionReader half of CeibaDbPageRepository, which provides $db and decodePage(). */
trait ReadsPageVersions
{
    public function publishedIndex(): array
    {
        return array_map(static fn (array $row): array => [
            'id' => (string) $row['id'], 'title' => (string) $row['title'], 'slug' => (string) $row['slug'], 'locale' => (string) $row['locale'],
            'group' => (string) $row['translation_group'], 'mode' => $row['missing_locale_mode'], 'published_at' => $row['published_at'],
        ], $this->rows("SELECT id, title, slug, locale, translation_group, missing_locale_mode, published_at FROM %s
            WHERE kind = 'page' AND status = 'published' ORDER BY slug, locale"));
    }

    public function findPublishedVersion(string $slug, string $locale): ?array
    {
        $rows = $this->rows("SELECT * FROM %s WHERE kind = 'page' AND status = 'published' AND slug = ? AND locale = ?", [$slug, $locale]);

        return $this->decodePage($rows[0] ?? null);
    }

    public function versions(string $group): array
    {
        return $this->rows("SELECT id, title, slug, locale, translation_group, missing_locale_mode, status, published_at, updated_at
            FROM %s WHERE kind = 'page' AND translation_group = ? ORDER BY locale", [$group]);
    }

    public function ownerOfAddress(string $slug, string $locale): ?string
    {
        $rows = $this->rows('SELECT id FROM %s WHERE slug = ? AND locale = ?', [$slug, $locale]);

        return isset($rows[0]) ? (string) $rows[0]['id'] : null;
    }

    public function setMissingLocaleMode(string $group, ?string $mode): void
    {
        $this->rows("UPDATE %s SET missing_locale_mode = ? WHERE kind = 'page' AND translation_group = ?", [$mode, $group]);
    }

    /** @param list<mixed> $params @return list<array<string, mixed>> */
    private function rows(string $sql, array $params = []): array
    {
        $query = $this->db->pdo()->prepare(sprintf($sql, '`' . $this->db->getPrefix() . 'pages`'));
        $query->execute($params);

        return $query->columnCount() > 0 ? $query->fetchAll(\PDO::FETCH_ASSOC) : [];
    }
}
