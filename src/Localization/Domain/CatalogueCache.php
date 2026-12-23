<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** Cache port. Keys always carry the scope; see VersionedCache. */
interface CatalogueCache
{
    public function get(string $key): mixed;

    public function put(string $key, mixed $value): void;
}
