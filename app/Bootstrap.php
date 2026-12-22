<?php
/** Bootstrap entry: shared helpers, Application class and class autoloader. */
require_once __DIR__ . '/Core/functions.php';
require_once __DIR__ . '/Core/Application.php';

// Registering early lets both web (Application::run) and CLI (Application::bootCli)
// resolve Core/Service/Model/Middleware/Provider/Controller classes by name.
spl_autoload_register([Application::class, 'autoload']);
