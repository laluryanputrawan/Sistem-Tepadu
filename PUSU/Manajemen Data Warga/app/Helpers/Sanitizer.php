<?php

namespace App\Helpers;

class Sanitizer
{
    /**
     * Escape string for safe HTML output (XSS Protection)
     */
    public static function e(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Clean string value by trimming and stripping null bytes
     */
    public static function string(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $cleaned = trim(str_replace("\0", '', $value));
        return $cleaned === '' ? null : $cleaned;
    }

    /**
     * Clean integer value with min/max bounds
     */
    public static function int($value, ?int $min = null, ?int $max = null): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        $num = (int)$value;
        if ($min !== null && $num < $min) {
            return null;
        }
        if ($max !== null && $num > $max) {
            return null;
        }
        return $num;
    }

    /**
     * Normalize Gender string to standard 'Laki-laki' or 'Perempuan'
     */
    public static function gender($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $normalized = strtolower(trim((string)$value));
        if ($normalized === '1' || preg_match('/\b(laki|pria|male|m|l)\b/i', $normalized)) {
            return 'Laki-laki';
        }
        if ($normalized === '2' || preg_match('/\b(perempuan|wanita|female|f|p)\b/i', $normalized)) {
            return 'Perempuan';
        }
        return null;
    }

    /**
     * Clean and format NIK or KK number, handling scientific notation & decimals
     */
    public static function nikKk($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $str = trim((string)$value);
        if ($str === '' || $str === '-' || $str === '0' || $str === 'N/A') {
            return null;
        }

        // Clean trailing decimal e.g. '5201124107600194.0'
        $str = preg_replace('/\.0+$/', '', $str);

        // Convert scientific notation (e.g., 5.20112E+15) to full digits string
        if (preg_match('/^[0-9.]+[eE]\+[0-9]+$/', $str) || (is_numeric($str) && strpos($str, 'E') !== false)) {
            $floatVal = (float)$str;
            if ($floatVal > 1e10) {
                $str = sprintf('%.0f', $floatVal);
            }
        }

        $digits = preg_replace('/[^0-9]/', '', $str);
        return !empty($digits) ? $digits : null;
    }

    /**
     * Sanitize Filename to prevent directory traversal
     */
    public static function filename(string $name): string
    {
        $cleanName = basename($name);
        $cleanName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $cleanName);
        return preg_replace('/_{2,}/', '_', $cleanName);
    }
}
