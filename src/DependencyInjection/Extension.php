<?php

namespace Axioma\TranslationBundle\DependencyInjection;

use Axioma\TranslationBundle\Context\Shared\Config;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension as BaseExtension;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;

/**
 * This is the class that loads and manages your bundle configuration
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class Extension extends BaseExtension
{
    public const ALIAS = 'axioma_translation';

    /**
     * {@inheritDoc}
     */
    public function load(array $configs, ContainerBuilder $container)
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new XmlFileLoader($container, new FileLocator(__DIR__.'/../../config'));
        $loader->load('services.xml');

        if ('catalogue' === $config['source']) {
            $loader->load('catalogue/services.xml');
        } elseif ('yml' === $config['source']) {
            $loader->load('yaml/services.xml');
        } else {
            throw new \InvalidArgumentException(sprintf('Unknown source type "%s"', $config['source']));
        }

        $this->setConfigDefinition($container, $config);
    }

    public function getAlias(): string
    {
        return self::ALIAS;
    }

    public function getConfiguration(array $config, ContainerBuilder $container): Configuration
    {
        return new Configuration();
    }

    private function setConfigDefinition(ContainerBuilder $container, array $config): void
    {
        $definition = $container->getDefinition(Config::class);
        $definition = $definition
            ->setArgument('$sourceDir', $config['src_dir'])
            ->setArgument('$filterLocales', $config['locales']['filter'])
            ->setArgument('$whiteListLocales', $config['locales']['white_list'])
            ->setArgument('$blackListLocales', $config['locales']['black_list'])
            ->setArgument('$filterDomains', $config['domains']['filter'])
            ->setArgument('$whiteListDomains', $config['domains']['white_list'])
            ->setArgument('$blackListDomains', $config['domains']['black_list']);

        $container->setDefinition(Config::class, $definition);
    }
}
