<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Application;

use CeibaCms\Navigation\Domain\NavigationDocument;
use CeibaCms\Navigation\Domain\NavigationLinks;
use CeibaCms\Settings\Domain\Repository\SettingsRepositoryInterface;

/**
 * Draft and published site navigation, kept in the CMS settings. The editor saves whole drafts; publishing copies the
 * draft with resolved links, which the website draws from then on and the host exports to Moodle.
 */
final class ManageNavigation
{
    public const DRAFT = 'navigation_draft';
    public const PUBLISHED = 'navigation_published';

    public function __construct(private readonly SettingsRepositoryInterface $settings) {}

    /** @return array{draft: array, published: ?array, publishedAt: ?string, dirty: bool} */
    public function get(): array
    {
        $published = $this->published();
        $draft = $this->read(self::DRAFT) ?? ($published['doc'] ?? null);
        $draft = $draft !== null ? NavigationDocument::normalize(self::strip($draft)) : NavigationDocument::defaults();
        $publishedDoc = $published !== null ? NavigationDocument::normalize(self::strip($published['doc'])) : null;

        return ['draft' => $draft, 'published' => $publishedDoc, 'publishedAt' => $published['publishedAt'] ?? null,
            'dirty' => $publishedDoc === null || $publishedDoc !== $draft];
    }

    /** @param mixed $raw decoded JSON @return array the stored draft @throws \CeibaCms\Navigation\Domain\InvalidNavigation */
    public function saveDraft(mixed $raw): array
    {
        $doc = NavigationDocument::normalize($raw);
        $this->settings->set(self::DRAFT, json_encode($doc, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $doc;
    }

    public function reset(): array
    {
        return $this->saveDraft(NavigationDocument::defaults());
    }

    /**
     * Publishes the current draft. Returns the document resolved with absolute links, for the host to hand to Moodle.
     *
     * @return array<string, mixed>
     */
    public function publish(string $siteUrl, string $moodleUrl): array
    {
        $doc = $this->get()['draft'];
        $links = new NavigationLinks($siteUrl, $moodleUrl);
        $this->settings->set(self::PUBLISHED, json_encode([
            'doc' => $links->resolve($doc, false), 'publishedAt' => gmdate('c'),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->saveDraft($doc);

        return $links->resolve($doc, true);
    }

    /** @return array{doc: array, publishedAt: ?string}|null the published document with its site-relative hrefs */
    public function published(): ?array
    {
        $published = $this->read(self::PUBLISHED);
        return is_array($published['doc'] ?? null) ? $published : null;
    }

    private function read(string $key): ?array
    {
        $json = $this->settings->get($key);
        $value = is_string($json) ? json_decode($json, true) : null;
        return is_array($value) ? $value : null;
    }

    /** Drops the resolved hrefs before validating a stored document again. */
    private static function strip(array $doc): array
    {
        $item = function (array $it) use (&$item): array {
            unset($it['href']);
            $it['children'] = array_map($item, $it['children'] ?? []);
            return $it;
        };
        $doc['main'] = array_map($item, $doc['main'] ?? []);
        foreach ($doc['footer']['columns'] ?? [] as $c => $column) {
            $doc['footer']['columns'][$c]['items'] = array_map($item, $column['items'] ?? []);
        }
        return $doc;
    }
}
