<?php
declare(strict_types=1);

namespace CeibaCms\Support\Translation;

use CeibaCms\CeibaCms;
use CeibaCms\Localization\Domain\Repository\TranslationRepositoryInterface;

/**
 * Finds the translation repository of the current CMS container.
 *
 * Prefers the host's 'ceiba-cms' binding (the container the host built for the current application or request) and
 * falls back to CeibaCms::container() only when the host does not bind one. Called on every load, never cached, so
 * a host that rebuilds its container (new application instance, scoped binding) is always read through.
 */
final class TranslationRepositoryResolver
{
    public const BINDING = 'ceiba-cms';

    /** @var callable(): array */
    private $fallback;

    /**
     * @param object|null $app Host container exposing bound(string) and make(string) (e.g. Laravel's application).
     * @param (callable(): array)|null $fallback Defaults to CeibaCms::container().
     */
    public function __construct(private readonly ?object $app = null, ?callable $fallback = null)
    {
        $this->fallback = $fallback ?? static fn (): array => CeibaCms::container();
    }

    public function __invoke(): ?TranslationRepositoryInterface
    {
        $repository = $this->container()['repositories']['translation'] ?? null;

        return $repository instanceof TranslationRepositoryInterface ? $repository : null;
    }

    /** @return array<string, mixed> */
    private function container(): array
    {
        if ($this->app !== null && method_exists($this->app, 'bound') && $this->app->bound(self::BINDING)) {
            $container = $this->app->make(self::BINDING);

            return is_array($container) ? $container : [];
        }

        return ($this->fallback)();
    }
}
