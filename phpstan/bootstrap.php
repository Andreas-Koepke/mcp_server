<?php

/**
 * @file
 * Loads Drush's Symfony-specific classes for static analysis.
 */

declare(strict_types=1);

use Composer\Autoload\ClassLoader;
use Composer\InstalledVersions;
use Drush\Style\DrushStyle;
use Symfony\Component\HttpKernel\Kernel;

// Drush 12 registers this namespace during preflight, outside Composer's
// generated loader. PHPStan needs the real class hierarchy to check commands.
if (!class_exists(DrushStyle::class) && InstalledVersions::isInstalled('drush/drush')) {
  $directory = InstalledVersions::getInstallPath('drush/drush') . '/src-symfony-compatibility/v' . Kernel::MAJOR_VERSION;
  if (is_dir($directory)) {
    $loader = new ClassLoader();
    $loader->addPsr4('Drush\\', $directory);
    $loader->register();
  }
}
