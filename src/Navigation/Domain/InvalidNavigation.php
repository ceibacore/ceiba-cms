<?php
declare(strict_types=1);

namespace CeibaCms\Navigation\Domain;

use InvalidArgumentException;

/** A navigation document that may not be stored: `path` names the field (main.2.children.0.link) and `reason` why. */
final class InvalidNavigation extends InvalidArgumentException
{
    public function __construct(public readonly string $path, public readonly string $reason)
    {
        parent::__construct("Invalid navigation at {$path}: {$reason}");
    }
}
