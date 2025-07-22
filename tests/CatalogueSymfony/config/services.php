<?php

use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;

return function (ContainerConfigurator $configurator, ContainerBuilder $container) {
    $container->setParameter('enable_validation_annotations', PHP_MAJOR_VERSION === 7);

    $services = $configurator->services();

    $services->set('logger', NullLogger::class);
};
