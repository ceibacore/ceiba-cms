<?php
declare(strict_types=1);

namespace CeibaCms\Page\Application;

use InvalidArgumentException;
use CeibaCms\Page\Domain\Repository\PageRepositoryInterface;
use CeibaCms\Page\Domain\Repository\PageVersionReader;
use CeibaCms\Page\Localized\InvalidPageVersion;
use CeibaCms\Page\Localized\MissingLocaleMode;
use CeibaCms\Page\Localized\PageAddressRules;

/**
 * Updates page metadata (title, slug, layout, custom code...). Content is
 * versioned and changes only through SavePageContent/SavePageDraft; publication
 * changes only through PublishPage/UnpublishPage.
 */
final class UpdatePage
{
    private const FORBIDDEN = ['id', 'content', 'published_at', 'created_at', 'translation_group', 'kind'];
    private const OFFLINE_STATUSES = ['draft', 'archived'];

    public function __construct(
        private readonly PageRepositoryInterface $repo,
        private readonly ?PageAddressRules $rules = null,
        private readonly ?PageVersionReader $versions = null,
    ) {}

    /** @param array<string, mixed> $data */
    public function execute(string $id, array $data): void
    {
        $page = $this->repo->findById($id);
        if ($page === null) {
            throw new PageNotFound();
        }
        foreach (self::FORBIDDEN as $field) {
            if (array_key_exists($field, $data)) {
                throw new InvalidArgumentException($field === 'content'
                    ? 'Page content is versioned; save it with savePageContent'
                    : "Field {$field} cannot be updated");
            }
        }
        if (array_key_exists('status', $data)) {
            if ($data['status'] === $page['status']) {
                unset($data['status']);
            } elseif ($page['status'] === 'published' || !in_array($data['status'], self::OFFLINE_STATUSES, true)) {
                throw new InvalidArgumentException('Publication changes go through publishPage and unpublishPage');
            }
        }
        $data = $this->version($page, $data);
        if ($data === []) {
            return;
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->repo->update($id, $data);
    }

    /**
     * Language and address of the version. What to show when a language is missing belongs to all the versions.
     *
     * @param array<string, mixed> $page @param array<string, mixed> $data @return array<string, mixed>
     */
    private function version(array $page, array $data): array
    {
        if (array_key_exists('missing_locale_mode', $data)) {
            $mode = $data['missing_locale_mode'] === '' ? null : $data['missing_locale_mode'];
            if ($mode !== null && !MissingLocaleMode::valid($mode)) {
                throw new InvalidArgumentException('Invalid missing language mode');
            }
            $this->versions?->setMissingLocaleMode((string) $page['translation_group'], $mode);
            unset($data['missing_locale_mode']);
        }
        if ($this->rules === null || ($page['kind'] ?? 'page') !== 'page' || !(isset($data['locale']) || isset($data['slug']))) {
            return $data;
        }
        $locale = (string) $page['locale'];
        if (isset($data['locale']) && $data['locale'] !== $locale) {
            $locale = $this->rules->assertLocale($data['locale']);
            if (in_array($locale, array_column($this->versions?->versions((string) $page['translation_group']) ?? [], 'locale'), true)) {
                throw InvalidPageVersion::versionExists($locale);
            }
        }
        $slug = (string) ($data['slug'] ?? $page['slug']);
        if ($slug !== $page['slug'] || $locale !== $page['locale']) {
            $this->rules->assertAddress($slug, $locale, (string) $page['id']);
        }

        return $data;
    }
}
