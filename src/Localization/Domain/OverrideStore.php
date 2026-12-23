<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** Texts changed from a panel. One store per scope (the platform, or one academy): it never sees another scope. */
interface OverrideStore
{
    /** @return array<string, string> path => text of a module */
    public function messages(string $locale, string $module): array;

    public function put(string $locale, string $module, string $path, string $value, ?string $actorId): void;

    public function reset(string $locale, string $module, string $path): void;
}
