<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Domain;

/** Footer of the navigation document: link columns (one level), social profiles, contact, legal text, copyright. */
final class NavigationFooter
{
    public const MAX_COLUMNS = 4;
    public const MAX_COLUMN_LINKS = 10;
    public const MAX_SOCIALS = 8;

    /** @return array<string, mixed> */
    public static function normalize(mixed $raw, string $path = 'footer'): array
    {
        $raw = is_array($raw) ? $raw : [];
        $columns = [];
        foreach (is_array($raw['columns'] ?? null) ? array_values($raw['columns']) : [] as $i => $column) {
            $columns[] = self::column($column, "{$path}.columns.{$i}");
        }
        if (count($columns) > self::MAX_COLUMNS) {
            throw new InvalidNavigation("{$path}.columns", 'TOO_MANY');
        }
        $socials = [];
        foreach (is_array($raw['socials'] ?? null) ? array_values($raw['socials']) : [] as $i => $social) {
            $network = is_array($social) ? (string) ($social['network'] ?? '') : '';
            $url = is_array($social) ? trim((string) ($social['url'] ?? '')) : '';
            if (!in_array($network, NavigationIcons::SOCIAL, true)) {
                throw new InvalidNavigation("{$path}.socials.{$i}.network", 'INVALID_VALUE');
            }
            if (!preg_match('~^https://[^\s]{4,300}$~i', $url)) {
                throw new InvalidNavigation("{$path}.socials.{$i}.url", 'INVALID_LINK');
            }
            $socials[] = ['network' => $network, 'url' => $url];
        }
        if (count($socials) > self::MAX_SOCIALS) {
            throw new InvalidNavigation("{$path}.socials", 'TOO_MANY');
        }
        $contact = is_array($raw['contact'] ?? null) ? $raw['contact'] : [];
        $email = trim((string) ($contact['email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidNavigation("{$path}.contact.email", 'INVALID_VALUE');
        }
        $phone = trim((string) ($contact['phone'] ?? ''));
        if ($phone !== '' && !preg_match('/^\+?[0-9 ()\-.]{4,30}$/', $phone)) {
            throw new InvalidNavigation("{$path}.contact.phone", 'INVALID_VALUE');
        }

        return [
            'columns' => $columns,
            'socials' => $socials,
            'contact' => ['email' => $email, 'phone' => $phone, 'address' => self::text($contact['address'] ?? '', 160, "{$path}.contact.address")],
            'legal' => self::text($raw['legal'] ?? '', 500, "{$path}.legal"),
            'copyright' => self::text($raw['copyright'] ?? '', 120, "{$path}.copyright"),
        ];
    }

    /** @return array<string, mixed> */
    private static function column(mixed $raw, string $path): array
    {
        if (!is_array($raw) || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) ($raw['id'] ?? ''))) {
            throw new InvalidNavigation("{$path}.id", 'INVALID_ID');
        }
        $items = [];
        foreach (is_array($raw['items'] ?? null) ? array_values($raw['items']) : [] as $i => $item) {
            $items[] = NavigationItem::normalize($item, "{$path}.items.{$i}", 0);
        }
        if (count($items) > self::MAX_COLUMN_LINKS) {
            throw new InvalidNavigation("{$path}.items", 'TOO_MANY');
        }
        return ['id' => (string) $raw['id'], 'title' => NavigationItem::labels($raw['title'] ?? null, "{$path}.title", 40), 'items' => $items];
    }

    /** Plain text (no markup: it is escaped wherever it is drawn), newlines kept. */
    private static function text(mixed $raw, int $max, string $path): string
    {
        $text = trim(str_replace("\r", '', (string) $raw));
        if (mb_strlen($text) > $max) {
            throw new InvalidNavigation($path, 'TOO_LONG');
        }
        return $text;
    }
}
