<?php
declare(strict_types=1);

namespace CeibaCms\Http\Controllers;

use CeibaCms\Localization\Application\LocaleResolver;
use CeibaCms\Localization\Domain\LocaleRequest;
use CeibaCms\Page\Localized\LocalizedSite;
use CeibaCms\Page\Localized\PageAddress;
use CeibaCms\Routing\Domain\Service\ReservedPathChecker;

/** Public pages of the module's own HTTP adapter, each one in the visitor's language (FEAT-027). */
final class PublicSiteController
{
    private const COOKIE = 'ceiba_locale';
    private const YEAR = 31536000;

    public function __construct(
        private readonly LocalizedSite $site,
        private readonly LocaleResolver $resolver,
        private readonly PageRenderController $pages,
        private readonly HomeController $home,
        private readonly ReservedPathChecker $reserved,
    ) {}

    public function show(string $path): void
    {
        if ($this->reserved->isReserved($path)) {
            PublicPageResponses::notFound();
            return;
        }
        $choice = $this->site->choose($path, $_GET['lang'] ?? null);
        if ($choice !== null) {
            setcookie(self::COOKIE, $choice['locale'], ['expires' => time() + self::YEAR, 'path' => '/', 'samesite' => 'Lax']);
            $this->redirect($choice['location'], 302);
            return;
        }
        $locale = $this->resolver->resolve(LocaleRequest::site(null, null, $_COOKIE[self::COOKIE] ?? null, $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? null))->locale;
        $address = $this->site->resolve($path, $locale);
        if ($address->isMultilingual()) {
            foreach (LocalizedSite::HEADERS as $name => $value) {
                header("{$name}: {$value}");
            }
        }
        if ($address->kind === PageAddress::REDIRECT) {
            $this->redirect((string) $address->location, $address->status);
        } elseif ($address->path !== '/' && $this->reserved->isReserved($address->path)) {
            PublicPageResponses::notFound(); // /en/admin
        } elseif ($address->kind === PageAddress::OTHER && $address->path === '/') {
            $this->home->index();
        } else {
            $this->pages->show(trim($address->path, '/'), $address->isHome, $address);
        }
    }

    private function redirect(string $location, int $status): void
    {
        $query = array_diff_key($_GET, ['lang' => 1, 'path' => 1]);
        header('Location: ' . $location . ($query === [] ? '' : '?' . http_build_query($query)), true, $status);
    }
}
