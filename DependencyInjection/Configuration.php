<?php

namespace Axioma\TranslationBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
class Configuration implements ConfigurationInterface
{
    /**
     * {@inheritDoc}
     */
    public function getConfigTreeBuilder()
    {
        $treeBuilder = new TreeBuilder();
        $rootNode = $treeBuilder->root('axioma_translation');

        // Here you should define the parameters that are allowed to
        // configure your bundle. See the documentation linked above for
        // more information on that topic.

        //->scalarNode('src_dir')->defaultValue('%kernel.root_dir%/../src')->end()

        if (
            \Symfony\Component\HttpKernel\Kernel::MAJOR_VERSION < 3
            || (
                \Symfony\Component\HttpKernel\Kernel::MAJOR_VERSION === 3
                && \Symfony\Component\HttpKernel\Kernel::MINOR_VERSION < 3
            )
        ) {
            $rootNode
                ->children()
                ->scalarNode('src_dir')->defaultValue('%kernel.root_dir%/../src')->end()
                ->end();
        } else {
            $rootNode
                ->children()
                ->scalarNode('src_dir')->defaultValue('%kernel.project_dir%/translations/')->end()
                ->end();
        }

        return $treeBuilder;
    }
}
