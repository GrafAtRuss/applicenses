<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\View\License;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\LicenseManager;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;
    protected $log = [];

    public function display($tpl = null): void
    {
        $this->form = $this->get('Form');
        $this->item = $this->get('Item');

        if (\count($errors = $this->get('Errors'))) {
            throw new \RuntimeException(implode("\n", $errors), 500);
        }

        $id = (int) ($this->item->id ?? 0);

        if ($id > 0) {
            $this->log = (new LicenseManager())->logFor($id, 15);
        }

        $assets = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->useStyle('com_applicenses.admin');
        // Save and Apply call document.formvalidator. Without this script the click does nothing.
        $assets->useScript('form.validate');
        $assets->useScript('keepalive');

        $isNew = $id === 0;
        ToolbarHelper::title(Text::_($isNew ? 'COM_APPLICENSES_NEW' : 'COM_APPLICENSES_EDIT'), 'key');
        ToolbarHelper::apply('license.apply');
        ToolbarHelper::save('license.save');
        ToolbarHelper::cancel('license.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');

        parent::display($tpl);
    }
}
