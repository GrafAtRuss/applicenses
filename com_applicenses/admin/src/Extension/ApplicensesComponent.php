<?php

namespace Ermakov\Component\Applicenses\Administrator\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\MVCComponent;

/**
 * MVCComponent has no setRouterFactory(). The method lives on RouterServiceTrait,
 * which is what core components use on Joomla 5 and Joomla 6.
 */
class ApplicensesComponent extends MVCComponent implements RouterServiceInterface
{
    use RouterServiceTrait;
}
