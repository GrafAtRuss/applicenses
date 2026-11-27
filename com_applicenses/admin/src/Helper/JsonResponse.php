<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;

final class JsonResponse
{
    public static function send(array $payload, int $status, bool $cors = false): void
    {
        $app = Factory::getApplication();
        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->setHeader('Status', (string) $status, true);

        if ($cors) {
            $app->setHeader('Access-Control-Allow-Origin', '*', true);
            $app->setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS', true);
            $app->setHeader('Access-Control-Allow-Headers', 'Content-Type, Accept, X-Joomla-Token', true);
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $app->close();
    }
}
