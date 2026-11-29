<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

/**
 * Encrypted activation code built from the serial number and the license key.
 *
 * Successful online and offline checks return the same string. The application
 * decrypts it with the component option "seal_secret" and must see that pair.
 *
 * Layout of the bytes after the "APPL1." prefix, base64url without padding:
 *   nonce (12) || tag (16) || ciphertext
 * AES-256-GCM, no additional data. The key is SHA-256 of the secret.
 * The nonce is the first 12 bytes of HMAC-SHA256(key, "applicenses-seal-v1\n" + plaintext),
 * so the same pair always produces the same code.
 * Plaintext lines: serial, license key, application code, expiry or "-".
 */
final class ActivationSeal
{
    /**
     * Shared with applications that must check a code without calling the site.
     * A custom value in the component options replaces it. A 64-hex value left by
     * 1.2.2 was random and is replaced, because no application had that value.
     */
    public const DEFAULT_SECRET = 'c4e1a9b27f63d058e1b4a6c9d2f78031a5e6c8b0d4f9172e6a3b8c1d5e0f4a27';

    public static function seal(string $licenseKey, string $serial, string $app = '', ?string $expiresAt = null): string
    {
        $expires = ($expiresAt === null || trim($expiresAt) === '') ? '-' : trim($expiresAt);
        $plain = $serial . "\n" . $licenseKey . "\n" . $app . "\n" . $expires;
        $key = hash('sha256', self::secret(), true);
        $nonce = substr(hash_hmac('sha256', "applicenses-seal-v1\n" . $plain, $key, true), 0, 12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);

        if ($cipher === false || strlen($tag) !== 16) {
            throw new \RuntimeException('Could not encrypt the activation code.');
        }

        return 'APPL1.' . self::base64url($nonce . $tag . $cipher);
    }

    /**
     * @return array{serial: string, key: string, app: string, expires_at: string}|null
     */
    public static function open(string $code, ?string $secret = null): ?array
    {
        $code = trim($code);

        if (!str_starts_with($code, 'APPL1.')) {
            return null;
        }

        $raw = self::base64urlDecode(substr($code, 6));

        if ($raw === null || strlen($raw) < 29) {
            return null;
        }

        $nonce = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $key = hash('sha256', $secret ?? self::secret(), true);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, '');

        if ($plain === false) {
            return null;
        }

        $parts = explode("\n", $plain);

        if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }

        $expires = $parts[3] ?? '-';

        return [
            'serial' => $parts[0],
            'key' => $parts[1],
            'app' => $parts[2] ?? '',
            'expires_at' => $expires === '-' ? '' : $expires,
        ];
    }

    private static function secret(): string
    {
        static $cached = null;

        if ($cached !== null) {
            return $cached;
        }

        $params = ComponentHelper::getParams('com_applicenses');
        $secret = trim((string) $params->get('seal_secret', ''));

        if ($secret === '' || self::isAbandonedRandom($secret)) {
            $secret = self::DEFAULT_SECRET;
            self::store($secret);
            $params->set('seal_secret', $secret);
        }

        return $cached = $secret;
    }

    private static function isAbandonedRandom(string $secret): bool
    {
        return $secret !== self::DEFAULT_SECRET && preg_match('/^[0-9a-f]{64}$/', $secret) === 1;
    }

    private static function store(string $secret): void
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_applicenses'));
        $stored = json_decode((string) $db->setQuery($query)->loadResult(), true);

        if (!\is_array($stored)) {
            $stored = [];
        }

        $stored['seal_secret'] = $secret;
        $update = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote((string) json_encode($stored, JSON_UNESCAPED_UNICODE)))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_applicenses'));
        $db->setQuery($update)->execute();
    }

    private static function base64url(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function base64urlDecode(string $text): ?string
    {
        $text = strtr($text, '-_', '+/');
        $pad = strlen($text) % 4;

        if ($pad !== 0) {
            $text .= str_repeat('=', 4 - $pad);
        }

        $raw = base64_decode($text, true);

        return $raw === false ? null : $raw;
    }
}
