<?php
declare(strict_types=1);

namespace CeibaCms\DataSource\Infrastructure;

use CeibaCms\DataSource\Domain\DataQuery;
use CeibaDB;

/**
 * Runs a validated query on a dynamic module table (plan 07-A). Field names were checked against the module's
 * public fields by QueryValidator, so they are safe column names; values are always bound. Soft-deleted rows never
 * appear, nor unpublished ones when the module has a publication field (a false boolean, an empty or future date),
 * and the id breaks ties so pages never repeat or skip a record.
 */
final class ModuleQueryRunner
{
    /** @param (\Closure(): \DateTimeImmutable)|null $now the clock of scheduled publication (tests pass a fixed one) */
    public function __construct(private readonly CeibaDB $db, private readonly ?\Closure $now = null) {}

    /**
     * @param list<string> $searchFields
     * @param array{field: string, type: string}|null $publication the module's publication field
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function run(string $table, DataQuery $query, array $searchFields, ?array $publication = null): array
    {
        $rows = $this->filtered($table, $query, $searchFields, $publication);
        foreach ($query->sort as $sort) {
            $rows->orderBy($sort['field'], strtoupper($sort['direction']));
        }
        $rows->orderBy('id', 'ASC')->limit($query->pageSize, $query->offset());

        return ['items' => $rows->get(), 'total' => $this->filtered($table, $query, $searchFields, $publication)->count()];
    }

    /** @param array{field: string, type: string}|null $publication */
    public function findBy(string $table, string $field, string $value, ?array $publication = null): ?array
    {
        return $this->published($this->db->query($table)->whereNull('deleted_at'), $publication)->where($field, '=', $value)->first();
    }

    /** Only published records: a true boolean, or a date that is set and not in the future. */
    private function published(mixed $q, ?array $publication): mixed
    {
        if ($publication === null) {
            return $q;
        }
        $now = $this->now !== null ? ($this->now)() : new \DateTimeImmutable();

        return match ($publication['type']) {
            'boolean' => $q->where($publication['field'], '=', 1),
            'date' => $q->whereNotNull($publication['field'])->where($publication['field'], '<=', $now->format('Y-m-d')),
            default => $q->whereNotNull($publication['field'])->where($publication['field'], '<=', $now->format('Y-m-d H:i:s')),
        };
    }

    /**
     * @param list<string> $searchFields
     * @param array{field: string, type: string}|null $publication
     */
    private function filtered(string $table, DataQuery $query, array $searchFields, ?array $publication): mixed
    {
        $q = $this->published($this->db->query($table)->whereNull('deleted_at'), $publication);
        foreach ($query->filters as $filter) {
            $field = $filter['field'];
            $value = $filter['value'];
            match ($filter['op']) {
                'eq' => $q->where($field, '=', $value),
                'neq' => $q->where($field, '!=', $value),
                'gt' => $q->where($field, '>', $value),
                'gte' => $q->where($field, '>=', $value),
                'lt' => $q->where($field, '<', $value),
                'lte' => $q->where($field, '<=', $value),
                'in' => $q->whereIn($field, $value),
                'contains' => $q->whereRaw("`{$field}` LIKE ? ESCAPE '!'", ['%' . self::escapeLike((string) $value) . '%']),
                'starts_with' => $q->whereRaw("`{$field}` LIKE ? ESCAPE '!'", [self::escapeLike((string) $value) . '%']),
                'is_null' => $q->whereNull($field),
                'not_null' => $q->whereNotNull($field),
            };
        }
        if ($query->search !== null && $searchFields !== []) {
            $sql = implode(' OR ', array_map(fn (string $f) => "`{$f}` LIKE ? ESCAPE '!'", $searchFields));
            $q->whereRaw("({$sql})", array_fill(0, count($searchFields), '%' . self::escapeLike($query->search) . '%'));
        }

        return $q;
    }

    private static function escapeLike(string $value): string
    {
        return strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']); // ESCAPE '!' works in MySQL/MariaDB and SQLite
    }
}
