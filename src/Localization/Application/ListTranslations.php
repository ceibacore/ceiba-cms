<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Application;

/** Every text of a language as rows for the editing screen; `overridden` marks those changed from a panel. */
final class ListTranslations
{
    public function __construct(private readonly Catalogue $catalogue)
    {
    }

    /** @return list<array{group: string, key: string, value: string, overridden: bool}> */
    public function execute(string $locale): array
    {
        $rows = [];
        $editable = $this->catalogue->writableLayer();
        foreach ($this->catalogue->modules() as $module) {
            if ($editable->publicOnly && !$this->catalogue->isEditableByAcademy($module)) {
                continue;
            }
            $original = $this->catalogue->original($locale, $module);
            foreach ($this->catalogue->messages($locale, $module) as $path => $value) {
                $rows[] = ['group' => $module, 'key' => (string) $path, 'value' => $value,
                    'overridden' => $value !== ($original[$path] ?? $value)];
            }
        }

        return $rows;
    }
}
