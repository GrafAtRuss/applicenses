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
 * so the same pair always produces the same code. Plaintext is serial + "\n" + key.
 */
final class ActivationSeal
{
    public static function seal(string $licenseKey, string $serial): string
    {
        $plain = $serial . "\n" . $licenseKey;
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
     * @return array{serial: string, key: string}|null
     */
    public static function open(string $code, ?string $secret = null): ?array
    {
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

        $split = explode("\n", $plain, 2);

        if (count($split) !== 2 || $split[0] === '' || $split[1] === '') {
            return null;
        }

        return ['serial' => $split[0], 'key' => $split[1]];
    }

    private static function secret(): string
    {
        static $cached = null;

        if ($cached !== null) {
            return $cached;
        }

        $params = ComponentHelper::getParams('com_applicenses');
        $secret = trim((string) $params->get('seal_secret', ''));

        if ($secret !== '') {
            return $cached = $secret;
        }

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

        $existing = trim((string) ($stored['seal_secret'] ?? ''));

        if ($existing !== '') {
            $params->set('seal_secret', $existing);

            return $cached = $existing;
        }

        $stored['seal_secret'] = bin2hex(random_bytes(32));
        $update = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote((string) json_encode($stored, JSON_UNESCAPED_UNICODE)))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_applicenses'));
        $db->setQuery($update)->execute();
        $params->set('seal_secret', $stored['seal_secret']);

        return $cached = $stored['seal_secret'];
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
