<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** What the host knows about the visitor's language. Values are untrusted: the resolver keeps active languages only. */
final class LocaleRequest
{
    private function __construct(
        /** @var array<string, mixed> reason => candidate, in order of preference */
        public readonly array $candidates,
        public readonly ?string $acceptLanguage,
    ) {
    }

    /** Admin panels: the account wins, so the panel looks the same from every browser. */
    public static function panel(mixed $user, mixed $cookie, ?string $acceptLanguage): self
    {
        return new self(['user' => $user, 'cookie' => $cookie], $acceptLanguage);
    }

    /** Public site: the address wins, then an explicit choice. */
    public static function site(mixed $url, mixed $query, mixed $cookie, ?string $acceptLanguage): self
    {
        return new self(['url' => $url, 'query' => $query, 'cookie' => $cookie], $acceptLanguage);
    }
}
