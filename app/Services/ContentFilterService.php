<?php

namespace App\Services;

use App\Models\Setting;

class ContentFilterService
{
    /**
     * Return banned words list from settings (case-insensitive).
     * Accepts words separated by commas and/or new lines.
     * Empty lines and duplicates are removed.
     *
     * @return string[]
     */
    public function bannedWords(): array
    {
        try {
            $raw = (string) (Setting::where('key', 'banned_words')->value('value') ?? '');
        } catch (\Throwable $e) {
            $raw = '';
        }
        if ($raw === '') {
            return [];
        }
        // Normalize separators: commas and newlines
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        $parts = preg_split('/[\n,]+/', $raw);
        $words = array_values(array_unique(array_filter(array_map(function ($w) {
            $w = trim($w);
            // remove surrounding quotes if pasted with quotes
            $w = preg_replace('/^\"|\"$/', '', $w);

            return $w !== '' ? mb_strtolower($w) : '';
        }, $parts))));

        return $words;
    }

    /**
     * Returns the first banned word found in the given text, or null if none.
     */
    public function findInText(string $text): ?string
    {
        $hay = mb_strtolower($text);
        foreach ($this->bannedWords() as $w) {
            if ($w === '') {
                continue;
            }
            if (mb_strpos($hay, $w) !== false) {
                return $w;
            }
        }

        return null;
    }

    /**
     * Validate multiple fields. Returns an array of matches [field => word] for any offending field.
     *
     * @param  array<string,string>  $fields
     * @return array<string,string>
     */
    public function findInFields(array $fields): array
    {
        $off = [];
        foreach ($fields as $k => $v) {
            if (! is_string($v)) {
                continue;
            }
            $w = $this->findInText($v);
            if ($w !== null) {
                $off[$k] = $w;
            }
        }

        return $off;
    }
}
