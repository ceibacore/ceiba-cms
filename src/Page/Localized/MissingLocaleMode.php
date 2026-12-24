<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

/** What a visitor gets when a page has no version in their language. */
final class MissingLocaleMode
{
    public const SETTING = 'missing_locale_mode';
    public const NOTICE = 'notice';
    public const SILENT = 'silent';
    public const NOT_FOUND = 'not_found';
    public const ALL = [self::NOTICE, self::SILENT, self::NOT_FOUND];

    public static function valid(mixed $mode): bool
    {
        return in_array($mode, self::ALL, true);
    }

    /** The page's own choice, then the site's, then the notice. */
    public static function choose(mixed $page, mixed $site): string
    {
        return self::valid($page) ? $page : (self::valid($site) ? $site : self::NOTICE);
    }
}
