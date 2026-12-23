<?php
declare(strict_types=1);

namespace CeibaCms\Seeders;

use CeibaCms\Seeder\CmsSeeder;
use CeibaCms\Support\Helpers\UuidHelper;

/** Creates the languages of a new site, Spanish by default like Campus and Core. Their texts live in lang/; `translations` only holds later changes. */
class SystemTranslationsSeeder extends CmsSeeder
{
    public function run(): void
    {
        foreach ([['es', 'Español', 1], ['en', 'English', 0]] as [$code, $label, $default]) {
            $this->firstOrCreate('languages', ['code' => $code], [
                'id' => UuidHelper::v4(),
                'label' => $label,
                'is_active' => 1,
                'is_default' => $default,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
