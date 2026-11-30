<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Site\View\Activate;

\defined('_JEXEC') or die;

use Ermakov\Component\Applicenses\Administrator\Service\AppCatalog;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    protected $result;

    /** @var list<array<string, mixed>> */
    public array $apps = [];

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $this->result = $app->getUserState('com_applicenses.activate.result');
        $app->setUserState('com_applicenses.activate.result', null);
        $this->apps = (new AppCatalog())->list();

        $document = $app->getDocument();

        if (method_exists($document, 'getWebAssetManager')) {
            $assets = $document->getWebAssetManager();
            $assets->getRegistry()->addExtensionRegistryFile('com_applicenses');

            if (!$assets->assetExists('style', 'com_applicenses.site')) {
                $assets->registerStyle('com_applicenses.site', 'com_applicenses/css/site.css');
            }

            $assets->useStyle('com_applicenses.site');
        }

        parent::display($tpl);
    }
}
