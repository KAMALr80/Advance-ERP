<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SanitizeFilesArray
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Sanitize $_FILES array to remove non-array entries
        if (!empty($_FILES) && is_array($_FILES)) {
            foreach ($_FILES as $key => $file) {
                // Remove any entry that is not an array (corrupted entries like int 4)
                if (!is_array($file)) {
                    unset($_FILES[$key]);
                }
            }
        }

        return $next($request);
    }
}
