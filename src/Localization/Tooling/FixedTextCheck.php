<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling;

use CeibaCms\Localization\Tooling\FixedText\Finder;

/** Fixed texts of a project against its limits: the total only goes down and a closed path has none. */
final class FixedTextCheck
{
    /** @var array<string, list<array{line: int, kind: string, text: string}>>|null */
    private ?array $texts = null;

    public function __construct(private readonly ProjectConfig $config, private readonly CodeScanner $code)
    {
    }

    /** @return list<string> */
    public function problems(): array
    {
        $problems = [];
        foreach ($this->config->closed ?? [] as $path) {
            $problems = [...$problems, ...array_map(static fn (string $text): string => "{$text}: fixed text in a finished path", $this->list($path))];
        }
        $counts = $this->counts();
        foreach ($this->limits() ?? [] as $kind => $limit) {
            if (($counts[$kind] ?? 0) > $limit) {
                $name = $this->config->closed === null ? 'Fixed texts' : "Fixed texts ({$kind})";
                $problems[] = "{$name} went up from {$limit} to {$counts[$kind]}: use a key instead";
            }
        }

        return array_values(array_unique($problems));
    }

    /** @return list<string> "file:line [kind] text" of the texts under a path */
    public function list(string $path = ''): array
    {
        $list = [];
        foreach ($this->texts() as $file => $texts) {
            if (str_starts_with($file, $path)) {
                foreach ($texts as $text) {
                    $list[] = substr($file, strlen($this->config->root) + 1) . ":{$text['line']} [{$text['kind']}] {$text['text']}";
                }
            }
        }

        return $list;
    }

    /** Lowers the limits to what is left; never raises them. @return array<string, int> */
    public function lower(): array
    {
        $limits = $this->limits() ?? [];
        $counts = $this->counts();
        foreach ($counts as $kind => $count) {
            $limits[$kind] = min($count, $limits[$kind] ?? $count);
        }
        if ($this->config->baseline !== null) {
            $saved = $this->config->closed === null ? $limits['svelte'] : $limits;
            file_put_contents($this->config->baseline, json_encode(['fixedTexts' => $saved], JSON_PRETTY_PRINT) . "\n");
        }

        return $limits;
    }

    /** @return array<string, int> kind => texts */
    private function counts(): array
    {
        $counts = array_fill_keys($this->config->closed === null ? ['svelte'] : Finder::KINDS, 0);
        foreach (array_merge([], ...array_values($this->texts())) as $text) {
            if (isset($counts[$text['kind']])) {
                $counts[$text['kind']]++;
            }
        }

        return $counts;
    }

    /** A number alone is the limit of Svelte, from before the other kinds were counted. @return array<string, int>|null */
    private function limits(): ?array
    {
        $data = $this->config->baseline === null ? null : json_decode((string) @file_get_contents($this->config->baseline), true);
        $limits = $data['fixedTexts'] ?? null;

        return is_int($limits) ? ['svelte' => $limits] : (is_array($limits) ? $limits : null);
    }

    /** @return array<string, list<array{line: int, kind: string, text: string}>> */
    private function texts(): array
    {
        return $this->texts ??= array_filter(array_map(fn (array $texts): array => array_values(array_filter($texts,
            fn (array $text): bool => !in_array(preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', $text['text']), $this->config->allow, true))),
            $this->code->fixedTexts($this->config->ignore)));
    }
}
