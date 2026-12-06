<?php
declare(strict_types=1);
namespace CeibaCms\Menu\Application;

use CeibaCms\Menu\Domain\Repository\MenuRepositoryInterface;
use CeibaCms\Support\Validators\MenuValidator;

final class CreateMenuItem
{
    public function __construct(private MenuRepositoryInterface $repo) {}

    public function execute(array $data): string
    {
        MenuValidator::validateUrl($data['url'] ?? null);
        return $this->repo->saveMenuItem($data);
    }
}
