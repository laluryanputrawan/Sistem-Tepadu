<?php

namespace App\Helpers;

use Exception;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class DataWargaFormat
{
    public static function fileSize(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    public static function dateValue($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 1000 && (float) $value < 100000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (Exception $e) {
                // fallback to string parsing
            }
        }

        $str = trim((string) $value);
        if ($str === '' || $str === '-' || $str === '0' || $str === 'N/A') {
            return null;
        }

        $formats = [
            'Y-m-d',
            'm/d/Y',
            'd/m/Y',
            'm-d-Y',
            'd-m-Y',
            'd.m.Y',
            'Y/m/d',
            'Y.m.d',
            'm/d/y',
            'd/m/y',
        ];

        foreach ($formats as $fmt) {
            $d = \DateTime::createFromFormat($fmt, $str);
            if ($d && $d->format($fmt) === $str) {
                return $d->format('Y-m-d');
            }
        }

        $parsed = strtotime(str_replace('.', '-', $str));
        if ($parsed !== false && $parsed > 0) {
            return date('Y-m-d', $parsed);
        }

        return null;
    }

    public static function displayDate(?string $dateStr, string $format = 'd M Y'): string
    {
        if (empty($dateStr)) {
            return '-';
        }
        $time = strtotime($dateStr);

        return $time ? date($format, $time) : '-';
    }

    public static function displayDateTime(?int $timestamp): string
    {
        if (!$timestamp) {
            return '-';
        }

        return date('d M Y, H:i', $timestamp);
    }
}
