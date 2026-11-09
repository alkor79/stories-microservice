<?php

namespace App\Service;

/**
 * Accepts absolute http(s) URLs and relative media paths, the two forms stored
 * by this service. Anything a browser could run or send off-site is refused.
 */
class LinkValidator
{
    private const MAX_LENGTH = 255;

    public function isSafe(mixed $link): bool
    {
        if (!is_string($link) || '' === $link || strlen($link) > self::MAX_LENGTH) {
            return false;
        }

        // Browsers strip control characters and treat backslashes as slashes.
        if (preg_match('/[\x00-\x1f\x7f\\\\]/', $link) || trim($link) !== $link || str_starts_with($link, '//')) {
            return false;
        }

        if (!preg_match('/^([a-z][a-z0-9+.\-]*):/i', $link, $match)) {
            return true;
        }

        return in_array(strtolower($match[1]), ['http', 'https'], true) && !empty(parse_url($link, PHP_URL_HOST));
    }
}
