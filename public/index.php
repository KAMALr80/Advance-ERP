<?php

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * @package  Laravel
 * @author   Taylor Otwell <taylor@laravel.com>
 */

/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader for
| our application. We just need to utilize it! We'll simply require it
| into the script here so that we don't have to worry about manual
| loading any of our classes later on. It feels great to relax.
|
*/

require __DIR__.'/../bootstrap/autoload.php';

/*
|--------------------------------------------------------------------------
| Sanitize $_FILES Array
|--------------------------------------------------------------------------
|
| Remove any corrupted entries in the $_FILES superglobal before
| Laravel's Request object processes it.
|
*/

function sanitizeFilesArray(&$files) {
    if (!is_array($files)) {
        return;
    }
    
    $clean = [];
    
    foreach ($files as $name => $file) {
        if (!is_array($file)) {
            // Skip non-array entries entirely
            continue;
        }
        
        // Recursively clean nested arrays, removing non-scalar values
        $cleaned = cleanFileArray($file);
        if (!empty($cleaned)) {
            $clean[$name] = $cleaned;
        }
    }
    
    $_FILES = $clean;
}

function cleanFileArray($arr) {
    if (!is_array($arr)) {
        return null;
    }
    
    $result = [];
    
    foreach ($arr as $key => $value) {
        if (is_array($value)) {
            $cleaned = cleanFileArray($value);
            if ($cleaned !== null && !empty($cleaned)) {
                $result[$key] = $cleaned;
            }
        } elseif (is_string($value) || is_int($value)) {
            $result[$key] = $value;
        }
        // Skip anything else (objects, booleans, etc.)
    }
    
    return !empty($result) ? $result : null;
}

sanitizeFilesArray($_FILES);

/*
|--------------------------------------------------------------------------
| Turn On The Lights
|--------------------------------------------------------------------------
|
| We need to illuminate PHP development, so let us turn on the lights.
| This bootstraps the framework and gets it ready for use, then it
| will load up this application so that we can run it and send
| the responses back to the browser and delight our users.
|
*/

$app = require_once __DIR__.'/../bootstrap/app.php';

/*
|--------------------------------------------------------------------------
| Run The Application
|--------------------------------------------------------------------------
|
| Once we have the application, we can handle the incoming request
| through the kernel, and send the associated response back to
| the client's browser allowing them to enjoy the creative
| and wonderful application we have prepared for them.
|
*/

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

$response->send();

$kernel->terminate($request, $response);
