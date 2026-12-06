<?php
declare(strict_types=1);
namespace CeibaCms\Menu\Domain;

/**
 * Menu link URLs allowed in the CMS: http(s), mailto:, tel:, site-relative paths and #anchors.
 * Everything else (javascript:, data:, vbscript:, protocol-relative //host…) is rejected on save
 * and replaced by "#" on render, so a bad row in the database never reaches the page.
 */
final class SafeMenuUrl
{
    private const PATTERN = '~^(https?://[^\s]+|mailto:[^\s]+|tel:[+0-9()\-.\s]+|/(?!/)[^\s]*|#[^\s]*)$~i';

    public static function isAllowed(?string $url): bool
    {
        // Browsers drop control characters and leading spaces before reading the scheme ("java\tscript:").
        if ($url === null || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }
        return (bool) preg_match(self::PATTERN, trim($url));
    }

    public static function sanitize(?string $url): string
    {
        return self::isAllowed($url) ? trim((string) $url) : '#';
    }
}
