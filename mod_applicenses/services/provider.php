<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ModuleDispatcherFactoryInterface;
use Joomla\CMS\Extension\ModuleInterface;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\Ermakov\\Module\\Applicenses'));

        $container->set(
            ModuleInterface::class,
            static function (Container $container) {
                return new \Joomla\CMS\Extension\Module(
                    $container->get(ModuleDispatcherFactoryInterface::class),
                    null
                );
            }
        );
    }
};
