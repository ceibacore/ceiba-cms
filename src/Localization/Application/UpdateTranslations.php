<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Application;

use CeibaCms\Localization\Domain\Exception\I18nException;

/** Saves the rows of the editing screen: only the texts that really changed are stored. */
final class UpdateTranslations
{
    public function __construct(private readonly Catalogue $catalogue, private readonly SetOverride $setOverride)
    {
    }

    /** @param array<array-key, mixed> $rows rows with group, key and value @return int texts changed */
    public function execute(string $locale, array $rows, ?string $actorId = null): int
    {
        $changed = 0;
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['group'] ?? null) || !is_string($row['key'] ?? null) || !is_string($row['value'] ?? null)) {
                throw I18nException::invalid('Each text needs a group, a key and a value.');
            }
            $current = $this->catalogue->messages($locale, $row['group'])[$row['key']] ?? null;
            if ($current === null || trim($row['value']) !== trim($current)) {
                $this->setOverride->put($locale, "{$row['group']}.{$row['key']}", $row['value'], $actorId);
                $changed++;
            }
        }

        return $changed;
    }
}
