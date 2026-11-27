<?php

// Loads Composer's autoloader and the test namespace, so tests also run when the addon is
// linked into another install as a path repository (that install does not know autoload-dev).
$loader = require __DIR__.'/../vendor/autoload.php';
$loader->addPsr4('Urgesta\\Postcard\\Tests\\', __DIR__);
