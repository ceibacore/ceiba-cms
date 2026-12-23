<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Infrastructure;

use CeibaCms\Localization\Domain\OverrideStore;
use CeibaCms\Support\Helpers\UuidHelper;

/** Changed texts in cms_translations: `group` holds the module and `key` the path. */
final class CeibaDbOverrideStore implements OverrideStore
{
    public function __construct(private readonly \CeibaDB $db)
    {
    }

    public function messages(string $locale, string $module): array
    {
        $languageId = $this->languageId($locale);
        if ($languageId === null) {
            return [];
        }
        $rows = $this->db->query('translations')->where(['language_id' => $languageId, 'group' => $module])->get();

        return array_map('strval', array_column($rows, 'value', 'key'));
    }

    public function put(string $locale, string $module, string $path, string $value, ?string $actorId): void
    {
        $languageId = $this->languageId($locale) ?? throw new \RuntimeException('The language does not exist.');
        $where = ['language_id' => $languageId, 'group' => $module, 'key' => $path];
        $now = date('Y-m-d H:i:s');
        $change = ['value' => $value, 'updated_by' => $actorId, 'updated_at' => $now];
        $this->db->transaction(function (\CeibaDB $db) use ($where, $change, $now): void {
            if ($db->query('translations')->where($where)->exists()) {
                $db->query('translations')->where($where)->update($change);
            } else {
                $db->query('translations')->insert(['id' => UuidHelper::v4(), ...$where, ...$change, 'created_at' => $now]);
            }
        });
    }

    public function reset(string $locale, string $module, string $path): void
    {
        $languageId = $this->languageId($locale);
        if ($languageId !== null) {
            $this->db->query('translations')->where(['language_id' => $languageId, 'group' => $module, 'key' => $path])->delete();
        }
    }

    private function languageId(string $locale): ?string
    {
        $row = $this->db->query('languages')->where(['code' => $locale])->first();

        return $row === null ? null : (string) $row['id'];
    }
}
