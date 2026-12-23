<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** Language of a request and what decided it: url | query | user | cookie | browser | default. */
final class ResolvedLocale
{
    public function __construct(public readonly string $code, public readonly string $reason)
    {
    }
}
