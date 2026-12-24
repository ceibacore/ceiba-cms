<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\Page\Application\CreatePage;
use CeibaCms\Page\Application\GetPageWorkingRevision;
use CeibaCms\Page\Application\PageNotFound;
use CeibaCms\Page\Domain\Repository\PageRepositoryInterface;
use CeibaCms\Page\Domain\Repository\PageVersionReader;
use CeibaCms\Seo\Domain\Repository\SeoRepositoryInterface;
use CeibaDB;

/** The versions of a page, seen and created from any of them. */
final class ManagePageVersions
{
    /** Copied to a new version. The conditions go too: a translation must not open what the original restricts. */
    private const COPIED = ['title', 'layout_id', 'template', 'template_id', 'conditions', 'sort_order', 'missing_locale_mode',
        'custom_css_with_session', 'custom_css_without_session', 'custom_js_with_session', 'custom_js_without_session'];
    private const SEO = ['meta_title', 'meta_description', 'og_title', 'og_description', 'og_image', 'robots', 'schema_json'];

    public function __construct(
        private readonly CeibaDB $db,
        private readonly PageRepositoryInterface $pages,
        private readonly PageVersionReader $versions,
        private readonly PageAddressRules $rules,
        private readonly CreatePage $create,
        private readonly GetPageWorkingRevision $working,
        private readonly SeoRepositoryInterface $seo,
    ) {}

    /** Copies the page, with its unpublished changes, as a draft in another active language. @return string id of the new version */
    public function create(string $pageId, mixed $locale, ?string $actorId = null): string
    {
        $page = $this->page($pageId);
        $locale = $this->rules->assertLocale($locale);
        if (in_array($locale, array_column($this->versions->versions((string) $page['translation_group']), 'locale'), true)) {
            throw InvalidPageVersion::versionExists($locale);
        }
        $working = $this->working->execute($pageId);
        $data = array_intersect_key($page, array_flip(self::COPIED));
        if (is_array($data['conditions'] ?? null)) {
            $data['conditions'] = json_encode($data['conditions']);
        }
        $data = ['slug' => $this->freeSlug((string) $page['slug'], $locale), 'locale' => $locale, 'status' => 'draft',
            'content' => $working['root'] ?? $page['content'] ?? []] + $data;

        return $this->db->transaction(function () use ($pageId, $page, $data, $actorId): string {
            $id = $this->create->execute($data, $actorId, (string) $page['translation_group']);
            $seo = array_filter(array_intersect_key($this->seo->findByEntity('page', $pageId) ?? [], array_flip(self::SEO)),
                static fn (mixed $value): bool => $value !== null && $value !== '');
            if ($seo !== []) {
                $this->seo->upsert('page', $id, $seo); // without the canonical address, which belongs to the original
            }

            return $id;
        });
    }

    /**
     * Versions of a page's group. `outdated`: the default language was published after it.
     *
     * @return list<array{id: string, title: string, slug: string, locale: string, status: string, published_at: ?string, outdated: bool}>
     */
    public function of(string $pageId): array
    {
        return self::describe($this->versions->versions((string) $this->page($pageId)['translation_group']), $this->rules->defaultLocale());
    }

    /** @param list<array<string, mixed>> $rows versions of one group @return list<array<string, mixed>> */
    public static function describe(array $rows, string $default): array
    {
        $original = null;
        foreach ($rows as $row) {
            $original = $row['locale'] === $default && $row['status'] === 'published' ? (string) $row['published_at'] : $original;
        }

        return array_map(static fn (array $row): array => [
            'id' => (string) $row['id'], 'title' => (string) $row['title'], 'slug' => (string) $row['slug'],
            'locale' => (string) $row['locale'], 'status' => (string) $row['status'], 'published_at' => $row['published_at'],
            'outdated' => $original !== null && $row['locale'] !== $default && $row['status'] === 'published'
                && (string) $row['published_at'] < $original,
        ], $rows);
    }

    /** @return array<string, mixed> */
    private function page(string $id): array
    {
        $page = $this->pages->findById($id);

        return $page !== null && ($page['kind'] ?? 'page') === 'page' ? $page : throw new PageNotFound();
    }

    /** The same address when the language has it free, else with the language or a number at the end. */
    private function freeSlug(string $slug, string $locale): string
    {
        $candidate = $slug;
        for ($n = 1; !$this->rules->isFree($candidate, $locale) && $n < 100; $n++) {
            $candidate = $slug . '-' . strtolower($locale) . ($n > 1 ? "-{$n}" : '');
        }

        return $candidate;
    }
}
