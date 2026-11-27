<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\View\App;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;

    public function display($tpl = null): void
    {
        $this->form = $this->get('Form');
        $this->item = $this->get('Item');

        if (\count($errors = $this->get('Errors'))) {
            throw new \RuntimeException(implode("\n", $errors), 500);
        }

        Factory::getApplication()->getDocument()->getWebAssetManager()->useStyle('com_applicenses.admin');

        $isNew = (int) ($this->item->id ?? 0) === 0;
        ToolbarHelper::title(Text::_($isNew ? 'COM_APPLICENSES_APP_NEW' : 'COM_APPLICENSES_APP_EDIT'), 'cube');
        ToolbarHelper::apply('app.apply');
        ToolbarHelper::save('app.save');
        ToolbarHelper::cancel('app.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');

        parent::display($tpl);
    }
}
