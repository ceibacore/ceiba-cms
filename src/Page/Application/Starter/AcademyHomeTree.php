<?php
declare(strict_types=1);

namespace CeibaCms\Page\Application\Starter;

use InvalidArgumentException;

/**
 * Editable starter home of a new academy (under-construction notice, hero, benefits, call to action) as an ordinary
 * page tree of core components. Brand colours go in node styles, so the page looks like the academy before the owner
 * edits it. The notice is a normal block: the owner deletes it in the editor when the site is ready.
 */
final class AcademyHomeTree
{
    private const HEX = '/^#[0-9a-fA-F]{6}$/';
    private const SURFACE = '#F4F6F9';
    private const TEXT = '#253145';
    /** Id of the under-construction notice, the first block of the starter home. */
    public const NOTICE = 'ah-notice';

    /**
     * @param array{name: string, tagline?: string, locale?: string, coursesUrl: string, loginUrl: string,
     *     primary: string, onPrimary: string, accent: string, onAccent: string} $v colours as #RRGGBB
     * @return list<array<string, mixed>>
     */
    public static function build(array $v): array
    {
        foreach (['primary', 'onPrimary', 'accent', 'onAccent'] as $key) {
            if (!preg_match(self::HEX, (string) ($v[$key] ?? ''))) {
                throw new InvalidArgumentException("Invalid colour {$key}");
            }
        }
        $c = AcademyHomeCopy::for($v['locale'] ?? 'es');
        $tagline = trim((string) ($v['tagline'] ?? '')) ?: $c['tagline'];

        return [self::notice($v, $c), self::hero($v, $c, $tagline), self::benefits($c), self::cta($v, $c)];
    }

    /** @return array<string, mixed> */
    private static function notice(array $v, array $c): array
    {
        return self::node(self::NOTICE, 'container', ['fluid' => true, 'class' => 'text-center'], [
            self::node('ah-notice-title', 'text', ['tag' => 'p', 'content' => $c['notice'], 'class' => 'fw-bold mb-1']),
            self::node('ah-notice-text', 'text', ['tag' => 'p', 'content' => $c['notice_text'], 'class' => 'small mb-0']),
        ], ['backgroundColor' => $v['accent'], 'color' => $v['onAccent'], 'paddingBlock' => '12px', 'paddingInline' => '16px']);
    }

    /** @return array<string, mixed> */
    private static function hero(array $v, array $c, string $tagline): array
    {
        return self::node('ah-hero', 'container', ['fluid' => true, 'class' => 'text-center'], [
            self::node('ah-hero-title', 'heading', ['level' => 1, 'text' => $v['name'], 'class' => 'display-4 fw-bold mb-3']),
            self::node('ah-hero-text', 'text', ['tag' => 'p', 'content' => $tagline, 'class' => 'lead mb-4 mx-auto'],
                [], ['maxWidth' => '640px', 'opacity' => 0.9]),
            self::button('ah-hero-courses', $c['courses'], $v['coursesUrl'], $v['accent'], $v['onAccent'], 'btn-lg m-1'),
            self::node('ah-hero-login', 'button', ['label' => $c['login'], 'url' => $v['loginUrl'], 'variant' => 'link',
                'class' => 'btn-lg m-1'], [], ['color' => $v['onPrimary'], 'borderWidth' => '1px', 'borderStyle' => 'solid',
                'borderColor' => $v['onPrimary'], 'borderRadius' => '10px']),
        ], ['backgroundColor' => $v['primary'], 'color' => $v['onPrimary'], 'paddingBlock' => '96px', 'paddingInline' => '16px']);
    }

    /** @return array<string, mixed> */
    private static function benefits(array $c): array
    {
        $cols = [];
        foreach (['b1', 'b2', 'b3'] as $key) {
            [$title, $text] = $c[$key];
            $cols[] = self::node("ah-{$key}", 'col', ['xs' => 12, 'md' => 4], [
                self::node("ah-{$key}-title", 'heading', ['level' => 3, 'text' => $title, 'class' => 'h5 fw-semibold']),
                self::node("ah-{$key}-text", 'text', ['tag' => 'p', 'content' => $text, 'class' => 'mb-0']),
            ], ['padding' => '24px', 'backgroundColor' => '#FFFFFF', 'borderRadius' => '16px']);
        }

        return self::node('ah-benefits', 'container', [], [
            self::node('ah-benefits-title', 'heading', ['level' => 2, 'text' => $c['benefits'], 'class' => 'text-center fw-bold mb-4']),
            self::node('ah-benefits-row', 'row', ['gutter' => '4'], $cols),
        ], ['paddingBlock' => '64px', 'color' => self::TEXT]);
    }

    /** @return array<string, mixed> */
    private static function cta(array $v, array $c): array
    {
        return self::node('ah-cta', 'container', ['fluid' => true, 'class' => 'text-center'], [
            self::node('ah-cta-title', 'heading', ['level' => 2, 'text' => $c['cta'], 'class' => 'fw-bold mb-2']),
            self::node('ah-cta-text', 'text', ['tag' => 'p', 'content' => $c['cta_text'], 'class' => 'mb-4']),
            self::button('ah-cta-courses', $c['courses'], $v['coursesUrl'], $v['primary'], $v['onPrimary'], 'btn-lg'),
        ], ['backgroundColor' => self::SURFACE, 'color' => self::TEXT, 'paddingBlock' => '64px', 'paddingInline' => '16px']);
    }

    /** @return array<string, mixed> */
    private static function button(string $id, string $label, string $url, string $bg, string $fg, string $class): array
    {
        return self::node($id, 'button', ['label' => $label, 'url' => $url, 'variant' => 'primary', 'class' => $class], [],
            ['backgroundColor' => $bg, 'borderColor' => $bg, 'color' => $fg, 'borderRadius' => '10px', 'fontWeight' => '600'],
            ['hover' => ['opacity' => 0.9], 'focus-visible' => ['borderColor' => $fg, 'borderWidth' => '2px']]);
    }

    /** @return array<string, mixed> */
    private static function node(string $id, string $type, array $props, array $children = [], array $base = [],
        array $states = []): array
    {
        $node = ['_id' => $id, 'type' => $type, 'props' => $props, 'children' => $children];
        if ($base !== [] || $states !== []) {
            $node['styles'] = array_filter(['base' => $base, 'states' => $states]);
        }
        return $node;
    }
}
