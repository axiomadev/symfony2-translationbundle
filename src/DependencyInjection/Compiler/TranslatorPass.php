<?php

namespace Axioma\TranslationBundle\DependencyInjection\Compiler;

use Axioma\TranslationBundle\Context\Catalogue\Translation\Translator;
use Axioma\TranslationBundle\Context\Shared\CacheService;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Translator compiler pass to automatically pass loader to the other services.
 *
 * @author Cédric Girard <c.girard@lexik.fr>
 */
class TranslatorPass implements CompilerPassInterface
{
    /**
     * {@inheritdoc}
     */
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('axioma.translation.repository')) {
            return;
        }

        $translator = $container
            ->findDefinition('translator.default')
            ->setClass(Translator::class)
            ->setArgument('$translationRepository', new Reference('axioma.translation.repository'))
            ->setArgument('$cacheService', new Reference(CacheService::class));


        $container->setDefinition('translator.default', $translator);
        $container->setAlias('translator', 'translator.default');
    }
}
