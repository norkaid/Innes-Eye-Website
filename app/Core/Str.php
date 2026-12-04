<?php

namespace App\Core;

class Str
{
    public static function slug(string $value, string $separator = '-'): string
    {
        $value = (string) (function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : $value);
        $value = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', $separator, $value));

        return trim($value, $separator);
    }

    public static function limit(?string $value, int $limit = 100, string $end = '…'): string
    {
        $value = (string) $value;

        return mb_strlen($value) <= $limit ? $value : rtrim(mb_substr($value, 0, $limit)).$end;
    }

    public static function words(?string $value, int $words = 30, string $end = '…'): string
    {
        $parts = preg_split('/\s+/u', trim((string) $value)) ?: [];

        return count($parts) <= $words ? trim((string) $value) : implode(' ', array_slice($parts, 0, $words)).$end;
    }

    /** Random string from an alphabet (default: letters and digits). */
    public static function random(int $length = 16, string $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'): string
    {
        $out = '';
        $max = strlen($alphabet) - 1;
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }

    public static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0F) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    public static function title(string $value): string
    {
        return mb_convert_case(str_replace(['_', '-'], ' ', $value), MB_CASE_TITLE);
    }

    /** Minimal Markdown-to-HTML for article bodies is not used: bodies are escaped and split into paragraphs. */
    public static function paragraphs(?string $text): string
    {
        $blocks = preg_split("/\R{2,}/", trim((string) $text)) ?: [];

        return implode("\n", array_map(fn ($b) => '<p>'.nl2br(e($b)).'</p>', array_filter($blocks, fn ($b) => trim($b) !== '')));
    }
}
