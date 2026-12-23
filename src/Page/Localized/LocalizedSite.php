<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

use CeibaCms\DataSource\Application\ContentRoutes;
use CeibaCms\Localization\Application\Catalogue;
use CeibaCms\Localization\Application\LocaleDirectory;
use CeibaCms\Settings\Domain\Repository\SettingsRepositoryInterface;

/** Entry point of the multilingual public site for hosts: resolve a path, then dress the page that is drawn. */
final class LocalizedSite
{
    /** The answer depends on the visitor's cookie and browser, so no shared cache may keep it. */
    public const HEADERS = ['Vary' => 'Cookie, Accept-Language', 'Cache-Control' => 'private, no-cache'];

    public function __construct(
        private readonly ResolvePageAddress $resolver,
        private readonly LocaleDirectory $directory,
        private readonly Catalogue $catalogue,
        private readonly ContentRoutes $routes,
        private readonly ?SettingsRepositoryInterface $settings = null,
    ) {}

    public function resolve(string $path, string $preferred, bool $servesHome = true): PageAddress
    {
        return $this->resolver->execute($path, $preferred, $servesHome);
    }

    /**
     * The visitor picked a language (`?lang=en`): the host stores it and redirects to `location`. null when it is not an
     * active language, and then the parameter means nothing.
     *
     * @return array{locale: string, location: string}|null
     */
    public function choose(string $path, mixed $lang, bool $servesHome = true): ?array
    {
        $codes = $this->directory->codes();
        if (!is_string($lang) || count($codes) < 2 || !in_array($lang, $codes, true)) {
            return null;
        }
        [, $bare] = (new VersionMap([], $codes, $this->directory->default(), $servesHome))->split($path);
        // One slash at the start whatever the visitor sent: never an address of another site.
        $bare = '/' . implode('/', array_map(rawurlencode(...), explode('/', ltrim(rawurldecode($bare), '/\\'))));

        return ['locale' => $lang, 'location' => $this->resolver->execute($bare, $lang, $servesHome)->location ?? $bare];
    }

    /**
     * Header, content and footer with their links in the visitor's language, the notice and the switcher.
     *
     * @param array{html: string, header: ?string, footer: string} $assembled `header` may be the host's own menu; other keys stay
     * @return array{html: string, header: ?string, footer: string}
     */
    public function dress(PageAddress $address, array $assembled): array
    {
        if ($address->isMultilingual()) {
            $links = new LocalizedLinks($address->map, $address->locale, $this->routes);
            foreach (['header', 'html', 'footer'] as $part) {
                $assembled[$part] = ($assembled[$part] ?? null) === null ? null : $links->apply((string) $assembled[$part]);
            }
        }
        $switcher = new LanguageSwitcher(array_column($this->directory->active(), 'label', 'code'), $this->text($address->locale, 'switcher'));
        $assembled = $switcher->place($address, $assembled, $this->settings?->get(LanguageSwitcher::SETTING) !== LanguageSwitcher::OFF);
        $assembled['html'] = $this->notice($address) . $assembled['html'];

        return $assembled;
    }

    /**
     * Page metadata with its canonical address, its versions for search engines and the language of the menus. An address
     * written by hand in the SEO of the page wins.
     *
     * @param array<string, mixed> $meta @param string $base scheme and host, `https://academy.example`
     * @return array<string, mixed>
     */
    public function meta(PageAddress $address, array $meta, string $base): array
    {
        $base = rtrim($base, '/');
        if (in_array($meta['canonical_url'] ?? null, [null, ''], true) && $address->status === 200) {
            $meta['canonical_url'] = $base . $address->canonical();
        }
        $meta['ui_lang'] = $address->locale;
        if (count($address->alternates) > 1) {
            $meta['hreflang'] = array_map(static fn (string $path): string => $base . $path, $address->alternates)
                + ['x-default' => $base . ($address->alternates[$address->map->default] ?? $address->canonical())];
        }

        return $meta;
    }

    private function notice(PageAddress $address): string
    {
        if (!$address->notice) {
            return '';
        }
        $links = [];
        foreach ($address->alternates as $locale => $path) {
            $links[] = '<a href="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '" hreflang="' . htmlspecialchars((string) $locale, ENT_QUOTES, 'UTF-8')
                . '" ' . LocalizedLinks::MARK . '>' . htmlspecialchars($this->language($address->locale, (string) $locale), ENT_QUOTES, 'UTF-8') . '</a>';
        }
        $text = htmlspecialchars($this->text($address->locale, 'only_available_in'), ENT_QUOTES, 'UTF-8');

        return '<div class="cms-locale-notice" role="note" lang="' . htmlspecialchars($address->locale, ENT_QUOTES, 'UTF-8') . '">'
            . str_replace(':languages', implode(', ', $links), $text) . '</div>';
    }

    /** "inglés" for a Spanish reader; the name given in the panel for any other language. */
    private function language(string $reader, string $locale): string
    {
        $name = $this->text($reader, 'languages.' . $locale);

        return $name !== '' ? $name : (array_column($this->directory->active(), 'label', 'code')[$locale] ?? $locale);
    }

    private function text(string $locale, string $key): string
    {
        $value = $this->catalogue->messages($locale, 'site')[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}
