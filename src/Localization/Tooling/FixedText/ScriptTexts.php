<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling\FixedText;

/** Spanish strings of JavaScript and TypeScript. Comments do not count. */
final class ScriptTexts
{
    private const TOKENS = '/\/\*.*?\*\/|(?<![:\'"`\\\\])\/\/[^\n]*|"((?:[^"\\\\\n]|\\\\.)*)"|\'((?:[^\'\\\\\n]|\\\\.)*)\'|`((?:[^`\\\\]|\\\\.)*)`/s';

    /** @return list<array{0: int, 1: string, 2: string}> */
    public static function find(string $code): array
    {
        $texts = [];
        preg_match_all(self::TOKENS, $code, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($found as $match) {
            [$text, $offset] = end($match);
            if (count($match) > 1 && Language::spanish($text)) {
                $texts[] = [$offset, 'script', $text];
            }
        }

        return $texts;
    }
}
