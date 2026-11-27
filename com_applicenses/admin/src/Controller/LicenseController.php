<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

class LicenseController extends FormController
{
    protected $view_list = 'licenses';
    protected $text_prefix = 'COM_APPLICENSES';
}
