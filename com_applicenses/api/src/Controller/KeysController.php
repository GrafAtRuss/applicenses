<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Api\Controller;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Helper\JsonResponse;
use Ermakov\Component\Applicenses\Administrator\Helper\RequestData;
use Ermakov\Component\Applicenses\Administrator\Service\LicenseManager;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

class KeysController extends BaseController
{
    public function generate(): void
    {
        $this->allow('core.create');
        $data = RequestData::body($this->input);

        try {
            $result = (new LicenseManager())->issue($data, $this->userId());
        } catch (\Throwable) {
            $this->serverError();
        }

        $this->emit($result);
    }

    public function browse(): void
    {
        $this->allow('core.manage');
        $filters = [
            'search' => $this->input->getString('search', ''),
            'status' => $this->input->getCmd('status', ''),
            'product' => $this->input->getString('product', ''),
            'app' => $this->input->getString('app', ''),
            'page' => $this->input->getInt('page', 1),
            'limit' => $this->input->getInt('limit', 20),
        ];
        $page = (new LicenseManager())->browse($filters);

        JsonResponse::send([
            'ok' => true,
            'code' => 'list',
            'message' => '',
            'licenses' => $page['items'],
            'page' => $page['page'],
            'limit' => $page['limit'],
            'total' => $page['total'],
        ], 200, false);
    }

    public function item(): void
    {
        $this->allow('core.manage');
        $id = $this->input->getInt('id');
        $manager = new LicenseManager();
        $license = $manager->get($id, true);

        if ($license === null) {
            JsonResponse::send([
                'ok' => false,
                'code' => 'not_found',
                'message' => Text::_('COM_APPLICENSES_ERR_NOT_FOUND'),
                'license' => null,
            ], 404, false);
        }

        JsonResponse::send([
            'ok' => true,
            'code' => 'item',
            'message' => '',
            'license' => $license,
            'log' => $manager->logFor($id),
        ], 200, false);
    }

    public function lookup(): void
    {
        $this->allow('core.manage');
        $key = $this->input->getString('key', '');
        $manager = new LicenseManager();
        $license = $manager->findByKey($key, true);

        if ($license === null) {
            JsonResponse::send([
                'ok' => false,
                'code' => 'not_found',
                'message' => Text::_('COM_APPLICENSES_ERR_NOT_FOUND'),
                'license' => null,
            ], 404, false);
        }

        JsonResponse::send([
            'ok' => true,
            'code' => 'item',
            'message' => '',
            'license' => $license,
            'log' => $manager->logFor((int) $license['id']),
        ], 200, false);
    }

    public function patch(): void
    {
        $this->allowAny(['core.edit', 'core.edit.state']);
        $id = $this->input->getInt('id');
        $data = RequestData::body($this->input);
        unset($data['license_key'], $data['serial'], $data['id']);

        try {
            $result = (new LicenseManager())->update($id, $data, $this->userId());
        } catch (\Throwable) {
            $this->serverError();
        }

        $this->emit($result);
    }

    public function revoke(): void
    {
        $this->allowAny(['core.edit.state', 'core.edit']);
        $id = $this->input->getInt('id');

        try {
            $result = (new LicenseManager())->revoke($id, $this->userId());
        } catch (\Throwable) {
            $this->serverError();
        }

        $this->emit($result);
    }

    /**
     * @param array<string, mixed> $result
     */
    private function emit(array $result): void
    {
        $status = (int) ($result['http'] ?? 200);
        unset($result['http']);
        JsonResponse::send($result, $status, false);
    }

    private function allow(string $action): void
    {
        $this->allowAny([$action]);
    }

    /**
     * @param array<int, string> $actions
     */
    private function allowAny(array $actions): void
    {
        $user = $this->app->getIdentity();

        if ($user) {
            foreach ($actions as $action) {
                if ($user->authorise($action, 'com_applicenses')) {
                    return;
                }
            }
        }

        JsonResponse::send([
            'ok' => false,
            'code' => 'forbidden',
            'message' => Text::_('JERROR_ALERTNOAUTHOR'),
            'license' => null,
        ], 403, false);
    }

    private function userId(): int
    {
        $user = $this->app->getIdentity();

        return $user ? (int) $user->id : 0;
    }

    private function serverError(): void
    {
        JsonResponse::send([
            'ok' => false,
            'code' => 'error',
            'message' => Text::_('COM_APPLICENSES_ERR_SERVER'),
            'license' => null,
        ], 500, false);
    }
}
