<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling\FixedText;

/** Texts of a Blade view: between tags, in attributes, and Spanish strings of its {{ }}, directives, @php and scripts. */
final class BladeTexts
{
    private const COMMENTS = '/\{\{--.*?--\}\}|<!--.*?-->/s';
    private const STYLES = '/<style.*?<\/style>/s';
    private const SCRIPTS = '/<script.*?<\/script>/s';
    private const CODE = ['/\{\{.*?\}\}|\{!!.*?!!\}/s', '/@php\b(?!\s*\().*?@endphp/s', '/@\w+\s*(\((?:[^()\'"]++|\'(?:[^\'\\\\]|\\\\.)*+\'|"(?:[^"\\\\]|\\\\.)*+"|(?1))*+\))/s'];

    /** @return list<array{0: int, 1: string, 2: string}> */
    public static function find(string $code): array
    {
        $clean = Finder::blank($code, [self::COMMENTS, self::STYLES]);
        $markup = Finder::blank($clean, [self::SCRIPTS]);
        $texts = [];
        foreach (self::CODE as $pattern) {
            preg_match_all($pattern, $markup, $found, PREG_OFFSET_CAPTURE);
            foreach ($found[0] as [$php, $offset]) {
                foreach (PhpTexts::find("<?php {$php}", 'blade') as [$at, $kind, $text]) {
                    $texts[] = [$offset + $at - 6, $kind, $text];
                }
            }
            $markup = Finder::blank($markup, [$pattern], "\x01");
        }
        $markup = Finder::blank($markup, ['/(?<!\w)@\w+/']);
        preg_match_all(self::SCRIPTS, $clean, $scripts, PREG_OFFSET_CAPTURE);
        foreach ($scripts[0] as [$script, $offset]) {
            foreach (ScriptTexts::find($script) as [$at, , $text]) {
                $texts[] = [$offset + $at, 'blade', $text];
            }
        }

        return [...Finder::markup($markup, 'blade'), ...$texts];
    }
}
