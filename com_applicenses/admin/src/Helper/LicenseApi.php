<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Helper;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Ermakov\Component\Applicenses\Administrator\Service\LicenseManager;
use Joomla\CMS\Factory;

/**
 * In-process API for other extensions installed on the same Joomla.
 *
 * use Ermakov\Component\Applicenses\Administrator\Helper\LicenseApi;
 *
 * $issued = LicenseApi::issue([
 *     'issued_to' => 'Иванов И.И.',
 *     'app' => 'kafedra',
 *     'expires_at' => '2027-12-31 23:59:59', // UTC, or null for no expiry
 * ]);
 * $key = $issued['license']['license_key'];
 *
 * LicenseApi::setIssuedTo($issued['license']['id'], 'Петров П.П.');
 * LicenseApi::assignAppByKey($key, 'kafedra');
 * LicenseApi::saveApp(['title' => 'Кафедра', 'code' => 'kafedra']);
 *
 * LicenseApi::revoke($issued['license']['id']);
 * LicenseApi::revokeByKey($key);
 * LicenseApi::setExpiry($id, '2028-01-01 00:00:00');
 * LicenseApi::setExpiryByKey($key, null);
 * $check = LicenseApi::activate($key, $serial, null, '', 'kafedra');
 * // $check['issued_to'], $check['expires_at'], $check['secret'], $check['ok'], $check['code']
 */
final class LicenseApi
{
    public static function issue(array $input = [], ?int $userId = null): array
    {
        return (new LicenseManager())->issue($input, self::userId($userId));
    }

    public static function update(int $id, array $input, ?int $userId = null): array
    {
        return (new LicenseManager())->update($id, $input, self::userId($userId));
    }

    public static function revoke(int $id, ?int $userId = null): array
    {
        return (new LicenseManager())->revoke($id, self::userId($userId));
    }

    public static function revokeByKey(string $licenseKey, ?int $userId = null): array
    {
        return (new LicenseManager())->revokeByKey($licenseKey, self::userId($userId));
    }

    public static function restore(int $id, ?int $userId = null): array
    {
        return (new LicenseManager())->restore($id, self::userId($userId));
    }

    public static function setExpiry(int $id, mixed $expiresAt, ?int $userId = null): array
    {
        return (new LicenseManager())->setExpiry($id, $expiresAt, self::userId($userId));
    }

    public static function setExpiryByKey(string $licenseKey, mixed $expiresAt, ?int $userId = null): array
    {
        return (new LicenseManager())->setExpiryByKey($licenseKey, $expiresAt, self::userId($userId));
    }

    public static function setIssuedTo(int $id, string $issuedTo, ?int $userId = null): array
    {
        return (new LicenseManager())->setIssuedTo($id, $issuedTo, self::userId($userId));
    }

    public static function setIssuedToByKey(string $licenseKey, string $issuedTo, ?int $userId = null): array
    {
        return (new LicenseManager())->setIssuedToByKey($licenseKey, $issuedTo, self::userId($userId));
    }

    /**
     * Assign a key to an application. Pass a code (`kafedra`), an id, or `0` / `''` to clear.
     */
    public static function assignApp(int $id, mixed $app, ?int $userId = null): array
    {
        return (new LicenseManager())->assignApp($id, $app, self::userId($userId));
    }

    public static function assignAppByKey(string $licenseKey, mixed $app, ?int $userId = null): array
    {
        return (new LicenseManager())->assignAppByKey($licenseKey, $app, self::userId($userId));
    }

    public static function saveApp(array $input, ?int $userId = null): array
    {
        return (new AppCatalog())->save($input, self::userId($userId));
    }

    public static function deleteApp(int $id): array
    {
        return (new AppCatalog())->delete($id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function apps(): array
    {
        return (new AppCatalog())->list();
    }

    public static function findApp(string $code): ?array
    {
        return (new AppCatalog())->findByCode($code);
    }

    public static function unbind(int $id, ?int $userId = null): array
    {
        return (new LicenseManager())->unbind($id, self::userId($userId));
    }

    public static function activate(string $licenseKey, string $serial, ?string $ip = null, string $client = '', string $appCode = ''): array
    {
        $ip ??= (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        return (new LicenseManager())->activate($licenseKey, $serial, $ip, $client, $appCode);
    }

    public static function get(int $id): ?array
    {
        return (new LicenseManager())->get($id, true);
    }

    public static function findByKey(string $licenseKey): ?array
    {
        return (new LicenseManager())->findByKey($licenseKey, true);
    }

    private static function userId(?int $userId): int
    {
        if ($userId !== null) {
            return $userId;
        }

        try {
            $identity = Factory::getApplication()->getIdentity();
        } catch (\Throwable) {
            return 0;
        }

        return $identity ? (int) $identity->id : 0;
    }
}
