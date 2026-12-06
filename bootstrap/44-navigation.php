<?php
declare(strict_types=1);

// Site navigation (plan academia pública AP-10): one document for the website menu, the footer and Moodle.

foreach ([
    'Domain/InvalidNavigation.php', 'Domain/NavigationIcons.php', 'Domain/NavigationItem.php', 'Domain/NavigationFooter.php',
    'Domain/NavigationDocument.php', 'Domain/NavigationLinks.php', 'Application/ManageNavigation.php',
    'Application/ExportNavigation.php', 'Presentation/NavigationWebRenderer.php',
] as $classFile) {
    require_once dirname(__DIR__) . '/src/Navigation/' . $classFile;
}

$manageNavigation = new \CeibaCms\Navigation\Application\ManageNavigation($settingsRepository);
