<?php
// Local development router for PHP's built-in server (not for production).
chdir(__DIR__ . '/public');
return require __DIR__ . '/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
