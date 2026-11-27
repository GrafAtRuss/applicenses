<?php

declare(strict_types=1);

namespace Joomla\Plugin\WebServices\Applicenses\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Application\BeforeApiRouteEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\ApiRouter;
use Joomla\Event\SubscriberInterface;
use Joomla\Router\Route;

final class Applicenses extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeApiRoute' => 'onBeforeApiRoute',
        ];
    }

    public function onBeforeApiRoute(BeforeApiRouteEvent $event): void
    {
        /** @var ApiRouter $router */
        $router = $event->getRouter();
        $formats = ['application/vnd.api+json', 'application/json'];
        $defaults = [
            'component' => 'com_applicenses',
            'format' => $formats,
        ];
        $public = $defaults;
        $public['public'] = true;

        $router->addRoutes([
            new Route(['POST'], 'v1/applicenses/keys', 'keys.generate', [], $defaults),
            new Route(['GET'], 'v1/applicenses/keys', 'keys.browse', [], $defaults),
            new Route(['GET'], 'v1/applicenses/keys/:id', 'keys.item', ['id' => '(\d+)'], $defaults),
            new Route(['PATCH'], 'v1/applicenses/keys/:id', 'keys.patch', ['id' => '(\d+)'], $defaults),
            new Route(['DELETE'], 'v1/applicenses/keys/:id', 'keys.revoke', ['id' => '(\d+)'], $defaults),
            new Route(['GET'], 'v1/applicenses/lookup', 'keys.lookup', [], $defaults),
            new Route(['POST'], 'v1/applicenses/apps', 'apps.create', [], $defaults),
            new Route(['GET'], 'v1/applicenses/apps', 'apps.browse', [], $defaults),
            new Route(['GET'], 'v1/applicenses/apps/:id', 'apps.item', ['id' => '(\d+)'], $defaults),
            new Route(['PATCH'], 'v1/applicenses/apps/:id', 'apps.patch', ['id' => '(\d+)'], $defaults),
            new Route(['DELETE'], 'v1/applicenses/apps/:id', 'apps.remove', ['id' => '(\d+)'], $defaults),
            new Route(['POST'], 'v1/applicenses/activate', 'activate.submit', [], $public),
        ]);
    }
}
