<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\View\Apps;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $pagination;
    protected $state;

    public function display($tpl = null): void
    {
        $this->items = $this->get('Items');
        $this->pagination = $this->get('Pagination');
        $this->state = $this->get('State');

        if (\count($errors = $this->get('Errors'))) {
            throw new \RuntimeException(implode("\n", $errors), 500);
        }

        $user = Factory::getApplication()->getIdentity();

        if (!$user || !$user->authorise('core.manage', 'com_applicenses')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        Factory::getApplication()->getDocument()->getWebAssetManager()->useStyle('com_applicenses.admin');

        ToolbarHelper::title(Text::_('COM_APPLICENSES_APPS'), 'cube');

        if ($user->authorise('core.create', 'com_applicenses')) {
            ToolbarHelper::addNew('app.add');
        }

        if ($user->authorise('core.delete', 'com_applicenses')) {
            ToolbarHelper::deleteList('COM_APPLICENSES_APP_DELETE_CONFIRM', 'apps.delete');
        }

        parent::display($tpl);
    }
}
