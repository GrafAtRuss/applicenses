<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\Input\Input;

final class RequestData
{
    public static function body(Input $input): array
    {
        if (isset($input->json) && \is_object($input->json) && method_exists($input->json, 'getRaw')) {
            $raw = (string) $input->json->getRaw();

            if ($raw !== '') {
                $decoded = json_decode($raw, true);

                if (\is_array($decoded)) {
                    return self::unwrap($decoded);
                }
            }
        }

        $raw = file_get_contents('php://input');

        if (\is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);

            if (\is_array($decoded)) {
                return self::unwrap($decoded);
            }
        }

        return [];
    }

    public static function unwrap(array $data): array
    {
        if (isset($data['data']) && \is_array($data['data']) && isset($data['data']['attributes']) && \is_array($data['data']['attributes'])) {
            return $data['data']['attributes'];
        }

        return $data;
    }

    public static function string(array $data, array $keys, string $fallback = ''): string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && \is_scalar($data[$key])) {
                return trim((string) $data[$key]);
            }
        }

        return $fallback;
    }
}
