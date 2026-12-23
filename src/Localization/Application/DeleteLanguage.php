<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Application;

use CeibaCms\Localization\Domain\Repository\LanguageRepositoryInterface;
use CeibaDB;

/** Removes a language and its changed texts. The default language stays: every other one falls back to it. */
final class DeleteLanguage
{
    public function __construct(private readonly CeibaDB $db, private readonly LanguageRepositoryInterface $languageRepo)
    {
    }

    public function execute(string $id): void
    {
        $language = $this->languageRepo->find($id);
        if ($language !== null && (int) $language['is_default'] === 1) {
            throw new \InvalidArgumentException('The default language cannot be deleted.');
        }
        $this->db->transaction(function (CeibaDB $db) use ($id): void {
            $db->query('translations')->where(['language_id' => $id])->delete();
            $this->languageRepo->delete($id);
        });
    }
}
