<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Application;

use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\Repository\LanguageRepositoryInterface;
use CeibaCms\Settings\Domain\Repository\SettingsRepositoryInterface;

/** Active languages and the default one. Without a database, or before any language exists: es and en. */
final class LocaleDirectory
{
    private const BUILT_IN = [
        ['code' => 'es', 'label' => 'Español', 'flag' => null],
        ['code' => 'en', 'label' => 'English', 'flag' => null],
    ];

    /** @var list<array<string, mixed>>|null */
    private ?array $rows = null;

    public function __construct(
        private readonly ?LanguageRepositoryInterface $languages = null,
        private readonly ?SettingsRepositoryInterface $settings = null,
        private readonly string $hostDefault = 'es',
    ) {
    }

    /** @return list<array{code: string, label: string, flag: ?string}> */
    public function active(): array
    {
        $active = [];
        foreach ($this->rows() as $row) {
            if ((bool) ($row['is_active'] ?? false) && LocaleCode::valid($row['code'] ?? null)) {
                $active[] = ['code' => $row['code'], 'label' => (string) ($row['label'] ?? $row['code']), 'flag' => $row['flag'] ?? null];
            }
        }

        return $active !== [] ? $active : self::BUILT_IN;
    }

    /** @return list<string> */
    public function codes(): array
    {
        return array_column($this->active(), 'code');
    }

    /** The site language setting, then the language marked as default, then the host's; always an active one. */
    public function default(): string
    {
        $codes = $this->codes();
        $marked = null;
        foreach ($this->rows() as $row) {
            $marked = (bool) ($row['is_default'] ?? false) ? ($row['code'] ?? null) : $marked;
        }
        foreach ([$this->siteLanguage(), $marked, $this->hostDefault] as $candidate) {
            if (in_array($candidate, $codes, true)) {
                return $candidate;
            }
        }

        return $codes[0];
    }

    private function siteLanguage(): mixed
    {
        try {
            return $this->settings?->get('site_language', null);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return list<array<string, mixed>> */
    private function rows(): array
    {
        try {
            return $this->rows ??= array_values($this->languages?->all() ?? []);
        } catch (\Throwable) {
            return $this->rows = [];
        }
    }
}
