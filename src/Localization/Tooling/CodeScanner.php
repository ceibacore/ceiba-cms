<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling;

/** Reads the code of a project: the keys it asks for and the fixed texts still written in its screens. */
final class CodeScanner
{
    private const CALL = '/(?<![\w$>])(?:__|tc|trans|trans_choice|@lang)\(\s*([\'"])([a-z][a-z0-9_]*(?:\/[a-z][a-z0-9_]*)?\.[A-Za-z0-9_.-]+)\1/';
    private const ATTRIBUTES = '/\b(?:placeholder|title|label|aria-label|alt|description|subtitle)="([^"{}]*\p{L}{2,}[^"{}]*)"/u';

    /** @param list<string> $paths */
    public function __construct(private readonly array $paths)
    {
    }

    /** @return array<string, list<string>> key => files that use it */
    public function keys(): array
    {
        $keys = [];
        foreach ($this->files(['svelte', 'ts', 'js', 'php']) as $file) {
            preg_match_all(self::CALL, (string) file_get_contents($file), $found);
            foreach (array_unique($found[2]) as $key) {
                $keys[$key][] = $file;
            }
        }
        ksort($keys);

        return $keys;
    }

    /** Approximate on purpose: only its trend matters. @return array<string, int> file => fixed texts */
    public function fixedTexts(): array
    {
        $counts = [];
        foreach ($this->files(['svelte']) as $file) {
            $count = self::countFixed((string) file_get_contents($file));
            if ($count > 0) {
                $counts[$file] = $count;
            }
        }

        return $counts;
    }

    public static function countFixed(string $svelte): int
    {
        $markup = (string) preg_replace('/<script.*?<\/script>|<style.*?<\/style>|<!--.*?-->/s', '', $svelte);
        for ($depth = 0; $depth < 8; $depth++) {
            $markup = (string) preg_replace('/\{[^{}]*\}/', "\x01", $markup);
        }
        preg_match_all('/>([^<>]*)</', $markup, $texts);
        $visible = array_filter($texts[1], static fn (string $text): bool => preg_match('/\p{L}{2,}/u', $text) === 1);

        return count($visible) + (int) preg_match_all(self::ATTRIBUTES, $markup);
    }

    /** @param list<string> $extensions @return iterable<string> */
    private function files(array $extensions): iterable
    {
        foreach ($this->paths as $path) {
            $found = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($found as $file) {
                if (in_array($file->getExtension(), $extensions, true)) {
                    yield $file->getPathname();
                }
            }
        }
    }
}
