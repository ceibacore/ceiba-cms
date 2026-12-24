<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/**
 * Optional for a LocalizationHost: public modules an academy may not change, such as payment, consent and security. A
 * pay button or a legal box with another text could mislead the buyer.
 */
interface ProtectsModules
{
    /** "*" at the end matches a folder. @return list<string> */
    public function protectedModules(): array;
}
