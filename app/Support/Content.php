<?php

namespace App\Support;

/** Long-form bilingual content (guide, landing pages) kept in resources/content/{en,hi}/*.php; English is the fallback. */
class Content
{
    public static function get(string $key): array
    {
        [$file, $path] = explode('.', $key, 2) + [1 => null];
        foreach ([app()->getLocale(), 'en'] as $locale) {
            $full = resource_path("content/$locale/$file.php");
            if (is_file($full)) {
                $data = require $full;
                $value = $path === null ? $data : data_get($data, $path);
                if ($value !== null) {
                    return $value;
                }
            }
        }

        return [];
    }
}
