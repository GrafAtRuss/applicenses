<?php

declare(strict_types=1);

namespace Ermakov\Module\Applicenses\Site\Dispatcher;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Ermakov\Component\Applicenses\Administrator\Service\LicenseManager;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

/**
 * Same activation as the site page: one application display name, key and serial.
 * The answer includes who the key was issued to and when it expires.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();
        $app = Factory::getApplication();
        $app->getLanguage()->load('com_applicenses', JPATH_SITE);
        $input = $app->getInput();

        if (strtoupper($input->getMethod()) === 'POST' && $input->post->getInt('mod_applicenses', 0) === 1) {
            if (!Session::checkToken('post')) {
                $app->enqueueMessage(Text::_('JINVALID_TOKEN'), 'error');
            } else {
                $result = (new LicenseManager())->activate(
                    $input->post->getString('key', ''),
                    $input->post->getString('serial', ''),
                    (string) $input->server->getString('REMOTE_ADDR', ''),
                    'module',
                    $input->post->getString('app', '')
                );
                $app->setUserState('mod_applicenses.result', $result);
            }

            $app->redirect((string) Uri::getInstance());
        }

        $data['result'] = $app->getUserState('mod_applicenses.result');
        $app->setUserState('mod_applicenses.result', null);
        $data['apps'] = (new AppCatalog())->list();
        $app->getDocument()->getWebAssetManager()->useStyle('com_applicenses.site');

        return $data;
    }
}
