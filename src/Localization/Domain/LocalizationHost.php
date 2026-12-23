<?php
declare(strict_types=1);

namespace CeibaCms\Localization\Domain;

/** What a host (Campus, Core) provides to the localization engine. */
interface LocalizationHost
{
    /** @return list<string> lang folders of the host, read after the CMS one (a later folder wins) */
    public function langPaths(): array;

    /** Modules anyone may read, and the only ones an academy may change. "*" at the end matches a folder. @return list<string> */
    public function publicModules(): array;

    /** Layers for the current request, from the weakest to the strongest. The scope comes from the server, never from input. @return list<OverrideLayer> */
    public function layers(): array;

    public function cache(): CatalogueCache;
}
