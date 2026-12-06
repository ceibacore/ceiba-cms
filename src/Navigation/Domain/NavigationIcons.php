<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Domain;

/** Closed list of navigation icons: one name, drawn with Bootstrap Icons on the web and Font Awesome in Moodle. */
final class NavigationIcons
{
    public const ALL = [
        'home' => ['bi' => 'bi-house', 'fa' => 'fa-house'],
        'courses' => ['bi' => 'bi-collection', 'fa' => 'fa-layer-group'],
        'book' => ['bi' => 'bi-book', 'fa' => 'fa-book'],
        'graduation' => ['bi' => 'bi-mortarboard', 'fa' => 'fa-graduation-cap'],
        'user' => ['bi' => 'bi-person', 'fa' => 'fa-user'],
        'group' => ['bi' => 'bi-people', 'fa' => 'fa-users'],
        'calendar' => ['bi' => 'bi-calendar3', 'fa' => 'fa-calendar'],
        'cart' => ['bi' => 'bi-cart', 'fa' => 'fa-cart-shopping'],
        'mail' => ['bi' => 'bi-envelope', 'fa' => 'fa-envelope'],
        'phone' => ['bi' => 'bi-telephone', 'fa' => 'fa-phone'],
        'map' => ['bi' => 'bi-geo-alt', 'fa' => 'fa-location-dot'],
        'info' => ['bi' => 'bi-info-circle', 'fa' => 'fa-circle-info'],
        'star' => ['bi' => 'bi-star', 'fa' => 'fa-star'],
        'chat' => ['bi' => 'bi-chat', 'fa' => 'fa-comment'],
        'link' => ['bi' => 'bi-link-45deg', 'fa' => 'fa-link'],
        'play' => ['bi' => 'bi-play-circle', 'fa' => 'fa-circle-play'],
    ];

    public const SOCIAL = ['facebook', 'instagram', 'x', 'linkedin', 'youtube', 'tiktok', 'whatsapp', 'telegram'];

    public static function has(string $name): bool
    {
        return isset(self::ALL[$name]);
    }

    public static function web(string $name): string
    {
        return self::ALL[$name]['bi'] ?? '';
    }

    public static function moodle(string $name): string
    {
        return self::ALL[$name]['fa'] ?? '';
    }
}
