<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling;

use CeibaCms\Localization\Tooling\FixedText\Finder;

/** Reads the code of a project: the keys it asks for and the fixed texts still written in its screens. */
final class CodeScanner
{
    private const CALL = '/(?<![\w$>])(?:__|tc|trans|trans_choice|@lang)\(\s*([\'"])([a-z][a-z0-9_]*(?:\/[a-z][a-z0-9_]*)?\.[A-Za-z0-9_.-]+)\1/';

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

    /** Approximate on purpose. @param list<string> $ignore folders without texts for people @return array<string, list<array{line: int, kind: string, text: string}>> */
    public function fixedTexts(array $ignore = []): array
    {
        $texts = [];
        foreach ($this->files(['svelte', 'ts', 'js', 'php']) as $file) {
            if (array_filter($ignore, static fn (string $path): bool => str_starts_with($file, $path)) !== []) {
                continue;
            }
            $found = Finder::find($file, (string) file_get_contents($file));
            if ($found !== []) {
                $texts[$file] = $found;
            }
        }
        ksort($texts);

        return $texts;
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
