<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Application;

use CeibaCms\Localization\Domain\LocaleCode;
use CeibaCms\Localization\Domain\Repository\LanguageRepositoryInterface;
use CeibaDB;

/** Adds a language. It needs no copied texts: whatever it lacks is read from its base or the default language. */
final class CreateLanguage
{
    public function __construct(private readonly CeibaDB $db, private readonly LanguageRepositoryInterface $languageRepo)
    {
    }

    /** @param array<string, mixed> $data */
    public function execute(array $data): string
    {
        if (!LocaleCode::valid($data['code'] ?? null)) {
            throw new \InvalidArgumentException('A valid language code is required, such as "es" or "es-CO".');
        }
        if (empty($data['label'])) {
            throw new \InvalidArgumentException('Language label is required.');
        }

        return $this->db->transaction(function () use ($data): string {
            if ((int) ($data['is_default'] ?? 0) === 1) {
                foreach ($this->languageRepo->all() as $language) {
                    if ((int) $language['is_default'] === 1) {
                        $this->languageRepo->update($language['id'], ['is_default' => 0]);
                    }
                }
            }

            return $this->languageRepo->create($data);
        });
    }
}
