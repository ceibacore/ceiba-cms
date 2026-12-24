<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Tooling\FixedText;

/** Spanish strings of PHP. Comments and what goes to a log do not count: nobody but the team reads them. */
final class PhpTexts
{
    /** @return list<array{0: int, 1: string, 2: string}> */
    public static function find(string $code, string $kind = 'php'): array
    {
        $texts = [];
        $offset = 0;
        $depth = null; // parentheses open inside a call to the log
        $previous = '';
        foreach (token_get_all($code) as $token) {
            [$id, $text] = is_array($token) ? $token : [null, $token];
            if ($depth !== null) {
                $depth += $text === '(' ? 1 : ($text === ')' ? -1 : 0);
                $depth = $depth === 0 && $text === ')' ? null : $depth;
            } elseif (($id === T_DOUBLE_COLON && preg_match('/^\\\\?(.*\\\\)?Log$/', $previous) === 1) || ($id === T_STRING && $text === 'logger')) {
                $depth = 0;
            } elseif (($id === T_CONSTANT_ENCAPSED_STRING || $id === T_ENCAPSED_AND_WHITESPACE) && Language::spanish(trim($text, "'\""))) {
                $texts[] = [$offset, $kind, trim($text, "'\"")];
            }
            $previous = $id === T_WHITESPACE ? $previous : $text;
            $offset += strlen($text);
        }

        return $texts;
    }
}
