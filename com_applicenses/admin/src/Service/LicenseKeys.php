<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;

/**
 * License key minting and normalisation.
 */
final class LicenseKeys
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function prefix(): string
    {
        $prefix = strtoupper((string) ComponentHelper::getParams('com_applicenses')->get('key_prefix', 'APPL'));
        $prefix = preg_replace('/[^A-Z0-9]/', '', $prefix) ?? '';

        if ($prefix === '' || \strlen($prefix) > 8) {
            return 'APPL';
        }

        return $prefix;
    }

    public static function mint(?string $prefix = null): string
    {
        $prefix = $prefix ?? self::prefix();
        $alphabet = self::ALPHABET;
        $size = \strlen($alphabet);

        $group = static function () use ($alphabet, $size): string {
            $bytes = random_bytes(4);
            $out = '';

            for ($i = 0; $i < 4; $i++) {
                $out .= $alphabet[\ord($bytes[$i]) % $size];
            }

            return $out;
        };

        return $prefix . '-' . $group() . '-' . $group() . '-' . $group() . '-' . $group();
    }

    public static function normalize(string $key): string
    {
        $key = strtoupper(preg_replace('/\s+/', '', $key) ?? '');

        if ($key === '' || \strlen($key) > 64 || !preg_match('/^[A-Z0-9-]{8,64}$/', $key)) {
            return '';
        }

        return $key;
    }

    public static function normalizeSerial(string $serial): string
    {
        $serial = trim($serial);
        $serial = preg_replace('/[\x00-\x1F\x7F]/u', '', $serial) ?? '';

        if ($serial === '' || \strlen($serial) > 190) {
            return '';
        }

        return $serial;
    }
}
