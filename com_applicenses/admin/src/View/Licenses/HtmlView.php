<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\View\Licenses;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $pagination;
    protected $state;
    protected $apps = [];

    public function display($tpl = null): void
    {
        $this->items = $this->get('Items');
        $this->pagination = $this->get('Pagination');
        $this->state = $this->get('State');
        $this->apps = (new AppCatalog())->list();

        if (\count($errors = $this->get('Errors'))) {
            throw new \RuntimeException(implode("\n", $errors), 500);
        }

        $user = Factory::getApplication()->getIdentity();

        if (!$user || !$user->authorise('core.manage', 'com_applicenses')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        Factory::getApplication()->getDocument()->getWebAssetManager()->useStyle('com_applicenses.admin');

        ToolbarHelper::title(Text::_('COM_APPLICENSES_LICENSES'), 'key');

        if ($user->authorise('core.create', 'com_applicenses')) {
            ToolbarHelper::addNew('license.add');
        }

        if ($user->authorise('core.edit.state', 'com_applicenses')) {
            ToolbarHelper::custom('licenses.revoke', 'unpublish', '', 'COM_APPLICENSES_REVOKE', true);
            ToolbarHelper::custom('licenses.restore', 'publish', '', 'COM_APPLICENSES_RESTORE', true);
        }

        if ($user->authorise('core.edit', 'com_applicenses')) {
            ToolbarHelper::custom('licenses.unbind', 'refresh', '', 'COM_APPLICENSES_UNBIND', true);
        }

        if ($user->authorise('core.delete', 'com_applicenses')) {
            ToolbarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'licenses.delete');
        }

        if ($user->authorise('core.admin', 'com_applicenses') || $user->authorise('core.options', 'com_applicenses')) {
            ToolbarHelper::preferences('com_applicenses');
        }

        parent::display($tpl);
    }
}
