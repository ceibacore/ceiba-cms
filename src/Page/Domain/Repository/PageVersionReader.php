<?php
declare(strict_types=1);

namespace CeibaCms\Page\Domain\Repository;

/** Pages as versions of a group (FEAT-027). Site parts are never included. */
interface PageVersionReader
{
    /**
     * Published pages without their content, ordered by slug and language.
     *
     * @return list<array{id: string, title: string, slug: string, locale: string, group: string, mode: ?string, published_at: ?string}>
     */
    public function publishedIndex(): array;

    /** The published page of an address in one language. @return array<string, mixed>|null */
    public function findPublishedVersion(string $slug, string $locale): ?array;

    /** Every version of a group, published or not, without the content. @return list<array<string, mixed>> */
    public function versions(string $group): array;

    /** Id of the page, published or not, that holds an address in a language. */
    public function ownerOfAddress(string $slug, string $locale): ?string;

    /** Writes the choice in all the versions of the group. */
    public function setMissingLocaleMode(string $group, ?string $mode): void;
}
