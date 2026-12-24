<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\DataSource\Application\ContentRoutes;
use CeibaCms\Localization\Domain\Exception\I18nException;
use CeibaDB;

/** What stops a language from being offered or deleted: an address that starts with its code, or pages written in it. */
final class LanguageUsage
{
    public function __construct(private readonly CeibaDB $db, private readonly ContentRoutes $routes) {}

    /** `/en/…` cannot be the English site and a page at the same time. */
    public function assertCodeIsFree(string $code): void
    {
        $query = $this->db->pdo()->prepare("SELECT title, slug FROM `{$this->db->getPrefix()}pages` WHERE kind = 'page' AND (slug = ? OR slug LIKE ?) ORDER BY slug LIMIT 1");
        $query->execute([$code, $code . '/%']);
        $page = $query->fetch(\PDO::FETCH_ASSOC);
        if ($page !== false) {
            throw I18nException::localeInUse("The page '{$page['title']}' already uses the address '/{$page['slug']}'. Change it first.");
        }
        if ($this->routes->searchPath() === $code || in_array($code, array_column($this->routes->all(), 'prefix'), true)) {
            throw I18nException::localeInUse("The content address '/{$code}' already uses this code. Change it first.");
        }
    }

    public function assertNoPages(string $code): void
    {
        $query = $this->db->pdo()->prepare("SELECT COUNT(*) FROM `{$this->db->getPrefix()}pages` WHERE kind = 'page' AND locale = ?");
        $query->execute([$code]);
        $count = (int) $query->fetchColumn();
        if ($count > 0) {
            throw I18nException::localeInUse("The site has {$count} pages in this language. Delete them, or deactivate the language to keep them.");
        }
    }
}
