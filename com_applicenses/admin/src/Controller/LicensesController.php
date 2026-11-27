<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Controller;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\LicenseManager;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Router\Route;

class LicensesController extends AdminController
{
    protected $text_prefix = 'COM_APPLICENSES';

    public function getModel($name = 'License', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    public function revoke(): void
    {
        $this->change('revoke');
    }

    public function restore(): void
    {
        $this->change('restore');
    }

    public function unbind(): void
    {
        $this->change('unbind');
    }

    private function change(string $action): void
    {
        $this->checkToken();
        $user = $this->app->getIdentity();
        $needed = $action === 'unbind' ? 'core.edit' : 'core.edit.state';

        if (!$user || !$user->authorise($needed, 'com_applicenses')) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_applicenses&view=licenses', false));

            return;
        }

        $ids = array_map('intval', (array) $this->input->get('cid', [], 'array'));
        $manager = new LicenseManager();
        $count = 0;

        foreach ($ids as $id) {
            if ($id <= 0) {
                continue;
            }

            $result = match ($action) {
                'revoke' => $manager->revoke($id, (int) $user->id),
                'restore' => $manager->restore($id, (int) $user->id),
                default => $manager->unbind($id, (int) $user->id),
            };

            if (!empty($result['ok'])) {
                $count++;
            }
        }

        $key = match ($action) {
            'revoke' => 'COM_APPLICENSES_N_REVOKED',
            'restore' => 'COM_APPLICENSES_N_RESTORED',
            default => 'COM_APPLICENSES_N_UNBOUND',
        };

        $this->setMessage(Text::sprintf($key, $count));
        $this->setRedirect(Route::_('index.php?option=com_applicenses&view=licenses', false));
    }
}
