<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Service;

\defined('_JEXEC') or die;

/**
 * Parses an expiry into a UTC SQL datetime.
 *
 * null  = perpetual (empty input)
 * false = unparseable
 * string = Y-m-d H:i:s UTC
 */
final class Expiry
{
    /**
     * @return string|null|false
     */
    public static function parse(mixed $value): string|null|false
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return null;
        }

        $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i', 'Y-m-d'];

        foreach ($formats as $format) {
            $dt = \DateTimeImmutable::createFromFormat('!' . $format, $value, new \DateTimeZone('UTC'));

            if (!$dt instanceof \DateTimeImmutable) {
                continue;
            }

            $errors = \DateTimeImmutable::getLastErrors();

            if (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0) {
                continue;
            }

            if ($dt->format($format) !== $value) {
                continue;
            }

            if ($format === 'Y-m-d') {
                $dt = $dt->setTime(23, 59, 59);
            }

            return $dt->format('Y-m-d H:i:s');
        }

        return false;
    }

    public static function isEmpty(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        $value = trim((string) $value);

        return $value === '' || str_starts_with($value, '0000-00-00');
    }

    public static function isPast(?string $expiresAt, ?\DateTimeImmutable $now = null): bool
    {
        if (self::isEmpty($expiresAt)) {
            return false;
        }

        $exp = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $expiresAt, new \DateTimeZone('UTC'));

        if (!$exp instanceof \DateTimeImmutable) {
            return false;
        }

        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $exp < $now;
    }
}
