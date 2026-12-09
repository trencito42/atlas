<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    function setting($key, $default = null)
    {
        static $settings = null;

        if ($settings === null) {
            $settings = cache()->rememberForever('settings', function () {
                return Setting::all()->pluck('value', 'key')->toArray();
            });
        }

        return $settings[$key] ?? $default;
    }
}

if (! function_exists('parseMinecraftColorCodes')) {
    /**
     * Convert Minecraft color codes (e.g., §a) to HTML spans with Tailwind color classes.
     * Returns safe HTML string. Text segments are escaped; only known style classes are added.
     */
    function parseMinecraftColorCodes(string $text): string
    {
        if (! str_contains($text, '§')) {
            return e($text);
        }

        $html = '';
        $parts = preg_split('/§([0-9a-fk-or])/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $currentColor = 'text-white';
        $bold = false;
        $italic = false;
        $underline = false;
        $strikethrough = false;

        for ($i = 0; $i < count($parts); $i++) {
            if ($i % 2 === 0) {
                if (! empty($parts[$i])) {
                    $classes = $currentColor;
                    if ($bold) {
                        $classes .= ' font-bold';
                    }
                    if ($italic) {
                        $classes .= ' italic';
                    }
                    if ($underline) {
                        $classes .= ' underline';
                    }
                    if ($strikethrough) {
                        $classes .= ' line-through';
                    }
                    $html .= '<span class="'.$classes.'">'.e($parts[$i]).'</span>';
                }
            } else {
                switch ($parts[$i]) {
                    case '0': $currentColor = 'text-black';
                        break;
                    case '1': $currentColor = 'text-blue-800';
                        break;
                    case '2': $currentColor = 'text-green-800';
                        break;
                    case '3': $currentColor = 'text-cyan-700';
                        break;
                    case '4': $currentColor = 'text-red-800';
                        break;
                    case '5': $currentColor = 'text-purple-800';
                        break;
                    case '6': $currentColor = 'text-amber-500';
                        break;
                    case '7': $currentColor = 'text-gray-400';
                        break;
                    case '8': $currentColor = 'text-gray-600';
                        break;
                    case '9': $currentColor = 'text-blue-500';
                        break;
                    case 'a': $currentColor = 'text-green-500';
                        break;
                    case 'b': $currentColor = 'text-cyan-400';
                        break;
                    case 'c': $currentColor = 'text-red-500';
                        break;
                    case 'd': $currentColor = 'text-purple-400';
                        break;
                    case 'e': $currentColor = 'text-yellow-400';
                        break;
                    case 'f': $currentColor = 'text-white';
                        break;
                    case 'k': /* obfuscated - ignore */ break;
                    case 'l': $bold = true;
                        break;
                    case 'm': $strikethrough = true;
                        break;
                    case 'n': $underline = true;
                        break;
                    case 'o': $italic = true;
                        break;
                    case 'r':
                        $currentColor = 'text-white';
                        $bold = $italic = $underline = $strikethrough = false;
                        break;
                }
            }
        }

        return '<span class="bg-zinc-700 px-2 py-1 rounded inline-flex items-center">'.$html.'</span>';
    }
}
