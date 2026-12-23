<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Presentation;

/** A response any host can send: Laravel in Campus and Core, plain PHP in the CMS. */
final class ApiResponse
{
    /** @param array<string, mixed>|null $body null = no body @param array<string, string> $headers */
    public function __construct(
        public readonly int $status,
        public readonly ?array $body,
        public readonly array $headers = [],
    ) {
    }
}
