<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** Shape changes between a lang file (nested arrays) and a flat path => text map. */
final class Messages
{
    /** @param array<array-key, mixed> $lines @return array<string, string> */
    public static function flatten(array $lines, string $prefix = ''): array
    {
        $flat = [];
        foreach ($lines as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            if (is_array($value)) {
                $flat += self::flatten($value, $path);
            } elseif (is_scalar($value)) {
                $flat[$path] = (string) $value;
            }
        }

        return $flat;
    }

    /** @param array<string, string> $flat @return array<array-key, mixed> */
    public static function nest(array $flat): array
    {
        $lines = [];
        foreach ($flat as $path => $value) {
            $node = &$lines;
            $parts = explode('.', (string) $path);
            $last = array_pop($parts);
            foreach ($parts as $part) {
                if (!isset($node[$part]) || !is_array($node[$part])) {
                    $node[$part] = [];
                }
                $node = &$node[$part];
            }
            $node[$last] = $value;
            unset($node);
        }

        return $lines;
    }

    /** Names of the :parameters of a text, sorted. Plural variants share theirs. @return list<string> */
    public static function parameters(string $text): array
    {
        preg_match_all('/(?<![\w:]):([a-zA-Z_]\w*)/', $text, $found);
        $names = array_values(array_unique(array_map('strtolower', $found[1])));
        sort($names);

        return $names;
    }

    /** The value with the spaces that the original has at its start and at its end. */
    public static function keepEdges(string $value, string $original): string
    {
        preg_match('/^(\s*).*?(\s*)$/su', $original, $edges);

        return ($edges[1] ?? '') . trim($value) . ($edges[2] ?? '');
    }
}
