<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** One layer of changes over the files. The store is resolved only on a cache miss, so a cached read opens no database. */
final class OverrideLayer
{
    /**
     * @param string $scope "platform" or "tenant:{id}"; part of every cache key
     * @param \Closure(): ?OverrideStore $store
     * @param bool $publicOnly an academy layer: only applies to public modules
     */
    public function __construct(
        public readonly string $scope,
        public readonly \Closure $store,
        public readonly bool $publicOnly = false,
    ) {
        if (preg_match('/^(platform|tenant:[A-Za-z0-9-]{1,64})$/D', $scope) !== 1) {
            throw new \InvalidArgumentException('Invalid localization scope');
        }
    }
}
