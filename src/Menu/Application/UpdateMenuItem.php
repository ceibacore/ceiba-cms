<?php
declare(strict_types=1);
namespace CeibaCms\Menu\Application;

use CeibaCms\Menu\Domain\Repository\MenuRepositoryInterface;
use CeibaCms\Support\Validators\MenuValidator;

final class UpdateMenuItem
{
    public function __construct(private MenuRepositoryInterface $repo) {}

    public function execute(string $id, array $data): void
    {
        MenuValidator::validateUrl($data['url'] ?? null);
        $this->repo->updateMenuItem($id, $data);
    }
}
