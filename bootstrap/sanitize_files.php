<?php
/**
 * Sanitize $_FILES array early in the request lifecycle.
 * This file is loaded via composer's autoload-files mechanism.
 */

if (!empty($_FILES) && is_array($_FILES)) {
    foreach ($_FILES as $key => $file) {
        // Remove any entry that is not an array (corrupted entries)
        if (!is_array($file)) {
            unset($_FILES[$key]);
        } else {
            // Recursively sanitize nested arrays
            sanitizeFileEntry($file, $_FILES[$key]);
        }
    }
}

/**
 * Recursively sanitize file entries.
 */
function sanitizeFileEntry($data, &$ref)
{
    if (!is_array($data) || !is_array($ref)) {
        return;
    }
    
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            if (isset($ref[$key])) {
                sanitizeFileEntry($value, $ref[$key]);
            }
        } elseif (!is_string($value) && !is_int($value)) {
            // Remove non-scalar values from file metadata
            if (isset($ref[$key])) {
                unset($ref[$key]);
            }
        }
    }
}
