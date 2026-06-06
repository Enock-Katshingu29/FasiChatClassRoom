<?php

declare(strict_types=1);

define('ROOT_PATH', __DIR__);

require ROOT_PATH . '/app/Core/Autoloader.php';

\App\Core\Autoloader::register();

$dbConfig = require ROOT_PATH . '/config/db.php';

\App\Core\BaseDeDonnees::configurer($dbConfig);
\App\Models\Session::demarrer();
