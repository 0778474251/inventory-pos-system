<?php
/**
 * Convert a stored relative path (uploads/xxx.png)
 * into a browser-safe URL
 */
function asset($path)
{
    if (!$path) return '';

    // Detect project root folder automatically
    $script = trim($_SERVER['SCRIPT_NAME'], '/');
    $project = explode('/', $script)[0];

    return '/' . $project . '/' . ltrim($path, '/');
}
