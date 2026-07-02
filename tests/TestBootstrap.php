<?php declare(strict_types=1);

/*
 * Lightweight bootstrap for pure unit tests: the tested services have no
 * kernel or database dependencies, so booting Shopware is not necessary.
 * Uses the Shopware root autoloader and registers the plugin namespaces.
 */

$loader = require dirname(__DIR__, 4) . '/vendor/autoload.php';

$loader->addPsr4('MichaBotProtection\\', dirname(__DIR__) . '/src');
$loader->addPsr4('MichaBotProtection\\Tests\\', __DIR__);
