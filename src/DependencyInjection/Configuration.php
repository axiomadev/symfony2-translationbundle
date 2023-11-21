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
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(Extension::ALIAS);
        $rootNode = $treeBuilder->getRootNode();

        // @formatter:off
        $rootNode
            ->children()
                ->arrayNode('templates')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('layout')->defaultValue('@SonataAdmin/standard_layout.html.twig')->end()
                    ->end()
                ->end()
                ->enumNode('source')
                    ->values(['yml', 'catalogue'])
                    ->defaultValue('yml')
                ->end()
                ->arrayNode('yml')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('src_dir')->defaultValue('%kernel.project_dir%/src')->end()
                    ->end()
                ->end()
                ->arrayNode('catalogue')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('load_db')->defaultTrue()->end()
                        ->scalarNode('cache_pool')
                            ->defaultValue('cache.app')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('locales')
                    ->addDefaultsIfNotSet()
                    ->validate()
                        ->ifTrue(function ($v) {
                            return $v['white_list'] && $v['black_list'];
                        })
                        ->thenInvalid('You must specify only one of "white_list" or "black_list"')
                    ->end()
                    ->children()
                        ->booleanNode('filter')->defaultFalse()->end()
                        ->arrayNode('white_list')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                        ->arrayNode('black_list')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('domains')
                    ->addDefaultsIfNotSet()
                    ->validate()
                        ->ifTrue(function ($v) {
                            return $v['white_list'] && $v['black_list'];
                        })
                        ->thenInvalid('You must specify only one of "white_list" or "black_list"')
                    ->end()
                    ->children()
                        ->booleanNode('filter')->defaultFalse()->end()
                        ->arrayNode('white_list')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                        ->arrayNode('black_list')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
            ->end();
        // @formatter:on

        return $treeBuilder;
    }
}
