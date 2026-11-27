<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;

class AppsController extends AdminController
{
    protected $text_prefix = 'COM_APPLICENSES';

    public function getModel($name = 'App', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
