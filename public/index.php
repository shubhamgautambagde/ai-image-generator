<?php
/**
 * Front controller. Every non-static request routes here; see .htaccess rewrite rules.
 * Shared hosting: set document root to ./public (or rewrite to it safely).
 */
require dirname(__DIR__) . '/app/Bootstrap.php';
Application::run();
