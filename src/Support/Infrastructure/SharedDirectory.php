<?php
declare(strict_types=1);

namespace CeibaCms\Support\Infrastructure;

use RuntimeException;

/**
 * Directories and files shared by the web server user and the console user (same group).
 *
 * A host usually runs the CMS under PHP-FPM (for example www-data) and from the console under another user.
 * Creating folders with 0755 (or under umask 022) removes group write, and with POSIX ACLs it also lowers the
 * ACL mask, so the other user cannot create files there. Every level created here gets 0775 explicitly.
 */
final class SharedDirectory
{
    public const DIRECTORY_MODE = 0775;
    public const FILE_MODE = 0664;

    public static function ensure(string $path): void
    {
        $path = rtrim($path, '/\\');
        if ($path === '' || is_dir($path)) {
            return;
        }

        self::ensure(dirname($path));
        if (!@mkdir($path, self::DIRECTORY_MODE) && !is_dir($path)) {
            throw new RuntimeException("Unable to create directory: {$path}");
        }
        @chmod($path, self::DIRECTORY_MODE); // mkdir applies umask; chmod does not
    }

    /** Makes a file written by one user readable and replaceable by the other users of the group. */
    public static function shareFile(string $file): void
    {
        @chmod($file, self::FILE_MODE);
    }
}
