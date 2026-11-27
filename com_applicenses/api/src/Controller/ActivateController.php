<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Api\Controller;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Helper\JsonResponse;
use Ermakov\Component\Applicenses\Administrator\Helper\RequestData;
use Ermakov\Component\Applicenses\Administrator\Service\LicenseManager;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

class ActivateController extends BaseController
{
    public function submit(): void
    {
        $cors = (bool) ComponentHelper::getParams('com_applicenses')->get('allow_cors', 1);
        $body = RequestData::body($this->input);
        $key = RequestData::string($body, ['key', 'license_key']);
        $serial = RequestData::string($body, ['serial', 'serial_number']);
        $client = RequestData::string($body, ['client']);
        $app = RequestData::string($body, ['app', 'app_code', 'code']);

        try {
            $result = (new LicenseManager())->activate(
                $key,
                $serial,
                (string) $this->input->server->getString('REMOTE_ADDR', ''),
                $client,
                $app
            );
        } catch (\Throwable) {
            JsonResponse::send([
                'ok' => false,
                'code' => 'error',
                'message' => Text::_('COM_APPLICENSES_ERR_SERVER'),
                'license' => null,
            ], 500, $cors);
        }

        $status = (int) ($result['http'] ?? 200);
        unset($result['http']);
        JsonResponse::send($result, $status, $cors);
    }
}
