<?php
declare(strict_types=1);
namespace CeibaCms\Menu\Application;
use CeibaCms\Menu\Domain\Repository\MenuRepositoryInterface;
final class GetMainNavbar
{
    /** Slug created by SystemMenusSeeder. */
    public const SLUG = 'main-menu';

    public function __construct(private readonly MenuRepositoryInterface $repo) {}
    public function execute(string $currentUrl): array
    {
        return [
            'menu'    => $this->repo->getMenuTree(self::SLUG),
            'logo'    => $this->repo->getActiveLogo(),
            'above'   => $this->repo->getActiveBanners('above'),
            'below'   => $this->repo->getActiveBanners('below'),
            'current' => $currentUrl,
        ];
    }
}
