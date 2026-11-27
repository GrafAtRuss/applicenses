<?php

declare(strict_types=1);

namespace Ermakov\Component\Applicenses\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class DisplayController extends BaseController
{
    protected $default_view = 'licenses';

    public function display($cachable = false, $urlparams = []): static
    {
        $view = $this->input->get('view', $this->default_view);
        $editing = \in_array($view, ['license', 'app'], true);
        $user = $this->app->getIdentity();

        if ($editing && (!$user || (!$user->authorise('core.edit', 'com_applicenses') && !$user->authorise('core.create', 'com_applicenses')))) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_applicenses&view=' . ($view === 'app' ? 'apps' : 'licenses'), false));

            return $this;
        }

        return parent::display($cachable, $urlparams);
    }
}
