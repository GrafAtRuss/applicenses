<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

class AppController extends FormController
{
    protected $view_list = 'apps';
    protected $text_prefix = 'COM_APPLICENSES';
}
