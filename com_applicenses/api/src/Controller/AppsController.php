<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Api\Controller;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Helper\JsonResponse;
use Ermakov\Component\Applicenses\Administrator\Helper\RequestData;
use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

class AppsController extends BaseController
{
    public function create(): void
    {
        $this->allow('core.create');
        $data = RequestData::body($this->input);
        unset($data['id']);

        try {
            $result = (new AppCatalog())->save($data, $this->userId());
        } catch (\Throwable) {
            $this->serverError();
        }

        $this->emit($result);
    }

    public function browse(): void
    {
        $this->allow('core.manage');

        JsonResponse::send([
            'ok' => true,
            'code' => 'list',
            'message' => '',
            'apps' => (new AppCatalog())->list(),
        ], 200, false);
    }

    public function item(): void
    {
        $this->allow('core.manage');
        $app = (new AppCatalog())->get($this->input->getInt('id'));

        if ($app === null) {
            $this->missing();
        }

        JsonResponse::send([
            'ok' => true,
            'code' => 'item',
            'message' => '',
            'app' => $app,
        ], 200, false);
    }

    public function patch(): void
    {
        $this->allowAny(['core.edit', 'core.edit.state']);
        $data = RequestData::body($this->input);
        $data['id'] = $this->input->getInt('id');

        try {
            $result = (new AppCatalog())->save($data, $this->userId());
        } catch (\Throwable) {
            $this->serverError();
        }

        $this->emit($result);
    }

    public function remove(): void
    {
        $this->allow('core.delete');

        try {
            $result = (new AppCatalog())->delete($this->input->getInt('id'));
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

    private function missing(): void
    {
        JsonResponse::send([
            'ok' => false,
            'code' => 'not_found',
            'message' => Text::_('COM_APPLICENSES_ERR_APP'),
            'app' => null,
        ], 404, false);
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
            'app' => null,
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
            'app' => null,
        ], 500, false);
    }
}
