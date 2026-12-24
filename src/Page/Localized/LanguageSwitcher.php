<?php
declare(strict_types=1);

namespace CeibaCms\Page\Localized;

/**
 * Language choice of the public site, drawn as plain links that work without JavaScript. It floats over a page with more
 * than one published version; where the author placed `{{FLOATING_LANGUAGE}}` or `#cms-language-switcher`, it goes there
 * and offers every active language. `?lang=` lets the host remember the choice.
 */
final class LanguageSwitcher
{
    public const SETTING = 'language_switcher';
    public const AUTO = 'auto';
    public const OFF = 'off';
    private const PLACE = '~(<div\b[^>]*\bid="(?:cms|floating)-language-switcher"[^>]*>)\s*(</div>)~i';
    private const TOKEN = '~\{\{FLOATING_LANGUAGE\}\}|\{\{FLOATING_LENGUAJE\}\}~i';

    /** @param array<string, string> $labels language => name in that language */
    public function __construct(private readonly array $labels, private readonly string $title) {}

    /**
     * @param array{html: string, header: ?string, footer: string} $page
     * @return array{html: string, header: ?string, footer: string}
     */
    public function place(PageAddress $address, array $page, bool $auto): array
    {
        $floating = $inline = '';
        if ($address->isMultilingual()) {
            $all = [];
            foreach ($address->map->locales as $locale) {
                $all[$locale] = $address->alternates[$locale] ?? $address->map->path($locale, trim($address->path, '/'));
            }
            $floating = $this->nav($all, $address->locale, true);
            $inline = $this->nav($all, $address->locale, false);
        }
        $placed = 0;
        foreach (['header', 'html', 'footer'] as $part) {
            if (($page[$part] ?? null) === null) {
                continue;
            }
            $page[$part] = preg_replace_callback(self::TOKEN, static fn (): string => $floating, $page[$part], -1, $tokens) ?? $page[$part];
            $page[$part] = preg_replace_callback(self::PLACE, static fn (array $m): string => $m[1] . $inline . $m[2], $page[$part], -1, $places) ?? $page[$part];
            $placed += $tokens + $places;
        }
        if ($placed === 0 && $auto && $address->isMultilingual() && count($address->alternates) > 1) {
            $page['html'] .= $this->nav($address->alternates, $address->locale, true);
        }

        return $page;
    }

    /** @param array<string, string> $links language => address */
    private function nav(array $links, string $current, bool $floating): string
    {
        $items = '';
        foreach ($links as $locale => $path) {
            $code = self::e((string) $locale);
            $items .= '<li><a href="' . self::e($path . '?lang=' . rawurlencode((string) $locale)) . '" lang="' . $code . '" hreflang="' . $code . '" '
                . LocalizedLinks::MARK . ((string) $locale === $current ? ' aria-current="true"' : '') . '>'
                . self::e($this->labels[$locale] ?? (string) $locale) . '</a></li>';
        }

        return '<nav class="cms-lang' . ($floating ? ' cms-lang-floating' : '') . '" aria-label="' . self::e($this->title) . '"><ul>' . $items . '</ul></nav>';
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    public static function css(): string
    {
        return '<style data-cms-language>'
            . '.cms-lang ul{display:flex;gap:.25rem;list-style:none;margin:0;padding:.25rem}'
            . '.cms-lang a{display:block;min-height:24px;padding:.35rem .75rem;border-radius:999px;color:#1e293b;font:600 .85rem/1.4 system-ui,sans-serif;text-decoration:none}'
            . '.cms-lang a:hover{background:#f1f5f9}.cms-lang a:focus-visible{outline:2px solid #0369a1;outline-offset:2px}'
            . '.cms-lang a[aria-current]{background:#e0f2fe;color:#075985}'
            . '.cms-lang-floating{position:fixed;right:1rem;bottom:1rem;z-index:1030;background:#fff;border:1px solid #cbd5e1;border-radius:999px;box-shadow:0 4px 12px rgba(0,0,0,.15)}'
            . '.cms-locale-notice{padding:.75rem 1rem;background:#fef3c7;color:#451a03;text-align:center;font:400 1rem/1.5 system-ui,sans-serif}'
            . '.cms-locale-notice a{color:inherit;font-weight:600}</style>';
    }
}
