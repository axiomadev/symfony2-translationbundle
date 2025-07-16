<?php

namespace Axioma\TranslationBundle\DependencyInjection\Compiler;

use Axioma\TranslationBundle\Context\Shared\Event\TranslationEvents;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class AddEventAliasesPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $eventAliases = $container->hasParameter('event_dispatcher.event_aliases') ?
            $container->getParameter('event_dispatcher.event_aliases') :
            [];
        $eventAliases = array_merge($eventAliases, TranslationEvents::ALIASES);

        $container->setParameter('event_dispatcher.event_aliases', $eventAliases);
    }
}
