<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling\FixedText;

/**
 * Texts still written in the code instead of a lang file. Four kinds: "svelte" (between tags and in attributes),
 * "script" (strings of Svelte and TypeScript), "blade" and "php". A line with "i18n-ignore", or the line before it, leaves
 * a text out; write the reason next to it.
 */
final class Finder
{
    public const KINDS = ['svelte', 'script', 'blade', 'php'];
    private const ATTRIBUTES = '/(?<![\w:-])(?:placeholder|title|label|aria-label|alt|description|subtitle)="([^"{}\x01]*\p{L}{2,}[^"{}\x01]*)"/u';

    /** @return list<array{line: int, kind: string, text: string}> */
    public static function find(string $file, string $code): array
    {
        $found = match (true) {
            str_ends_with($file, '.blade.php') => BladeTexts::find($code),
            str_ends_with($file, '.php') => PhpTexts::find($code),
            str_ends_with($file, '.svelte') => self::svelte($code),
            default => ScriptTexts::find($code),
        };
        $lines = explode("\n", $code);
        $texts = [];
        foreach ($found as [$offset, $kind, $text]) {
            $line = substr_count($code, "\n", 0, $offset) + 1;
            if (!str_contains(($lines[$line - 1] ?? '') . ($lines[$line - 2] ?? ''), 'i18n-ignore')) {
                $texts[] = ['line' => $line, 'kind' => $kind, 'text' => trim((string) preg_replace('/\s+/u', ' ', preg_replace("/\x01+/", '…', $text)))];
            }
        }

        return $texts;
    }

    /** Text between tags and in attributes. $markup keeps the offsets of the file. @return list<array{0: int, 1: string, 2: string}> */
    public static function markup(string $markup, string $kind): array
    {
        $texts = [];
        foreach (['/>([^<>]*)</', self::ATTRIBUTES] as $pattern) {
            preg_match_all($pattern, $markup, $found, PREG_OFFSET_CAPTURE);
            foreach ($found[1] as [$text, $offset]) {
                if (Language::visible($text)) {
                    $texts[] = [$offset + strlen($text) - strlen(ltrim($text, " \t\n\r\x01")), $kind, $text];
                }
            }
        }

        return $texts;
    }

    /** Hides a part of the code without moving the rest. @param list<string> $patterns */
    public static function blank(string $code, array $patterns, string $with = ' '): string
    {
        foreach ($patterns as $pattern) {
            $code = (string) preg_replace_callback($pattern, static fn (array $m): string => (string) preg_replace('/[^\n]/', $with, $m[0]), $code);
        }

        return $code;
    }

    /** @return list<array{0: int, 1: string, 2: string}> */
    private static function svelte(string $code): array
    {
        $markup = self::blank($code, ['/<script.*?<\/script>/s', '/<style.*?<\/style>/s', '/<!--.*?-->/s']);
        for ($depth = 0, $hidden = $markup; $depth < 8; $depth++) {
            $hidden = self::blank($hidden, ['/\{[^{}]*\}/'], "\x01");
        }
        // What is not markup is code: the scripts and the {expressions}.
        $script = self::blank($code, ['/<style.*?<\/style>/s', '/<!--.*?-->/s']);
        for ($i = 0, $length = strlen($code); $i < $length; $i++) {
            if ($markup[$i] !== ' ' && $markup[$i] !== "\n" && $hidden[$i] !== "\x01") {
                $script[$i] = ' ';
            }
        }

        return [...self::markup($hidden, 'svelte'), ...ScriptTexts::find($script)];
    }
}
