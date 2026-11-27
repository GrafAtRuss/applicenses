<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Site\Controller;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Helper\JsonResponse;
use Ermakov\Component\Applicenses\Administrator\Helper\RequestData;
use Ermakov\Component\Applicenses\Administrator\Service\LicenseManager;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class ActivateController extends BaseController
{
    /**
     * HTML offline activation. Same rules as the JSON API.
     */
    public function submit(): void
    {
        $this->checkToken('post');
        [$key, $serial, $client, $app] = $this->pair();
        $result = (new LicenseManager())->activate($key, $serial, $this->ip(), $client, $app);
        $this->app->setUserState('com_applicenses.activate.result', $result);
        $this->setRedirect(Route::_('index.php?option=com_applicenses&view=activate', false));
    }

    /**
     * Frontend JSON API for installed applications.
     * POST index.php?option=com_applicenses&task=activate.check&format=json
     */
    public function check(): void
    {
        $cors = (bool) ComponentHelper::getParams('com_applicenses')->get('allow_cors', 1);

        if (strtoupper($this->input->getMethod()) === 'OPTIONS') {
            JsonResponse::send(['ok' => true, 'code' => 'ok', 'message' => ''], 204, $cors);
        }

        try {
            [$key, $serial, $client, $app] = $this->pair();
            $result = (new LicenseManager())->activate($key, $serial, $this->ip(), $client, $app);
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

    /**
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    private function pair(): array
    {
        $body = RequestData::body($this->input);
        $key = RequestData::string($body, ['key', 'license_key']);
        $serial = RequestData::string($body, ['serial', 'serial_number']);
        $client = RequestData::string($body, ['client']);
        $app = RequestData::string($body, ['app', 'app_code', 'code']);

        if ($key === '') {
            $key = $this->input->post->getString('key', $this->input->getString('key', ''));
        }

        if ($serial === '') {
            $serial = $this->input->post->getString('serial', $this->input->getString('serial', ''));
        }

        if ($client === '') {
            $client = $this->input->post->getString('client', '');
        }

        if ($app === '') {
            $app = $this->input->post->getString('app', $this->input->getString('app', ''));
        }

        return [$key, $serial, $client, $app];
    }

    private function ip(): string
    {
        return (string) $this->input->server->getString('REMOTE_ADDR', '');
    }
}
