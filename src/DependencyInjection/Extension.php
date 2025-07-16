<?php

namespace Axioma\TranslationBundle\DependencyInjection;

use Axioma\TranslationBundle\Context\Catalogue\CatalogueCacheService;
use Axioma\TranslationBundle\Context\Shared\Config;
use Axioma\TranslationBundle\Context\Yaml\Manager\YamlTranslationManager;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension as BaseExtension;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;
use Symfony\Component\DependencyInjection\Reference;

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
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new XmlFileLoader($container, new FileLocator(__DIR__.'/../../config'));
        $loader->load('services.xml');

        if ('catalogue' === $config['source']) {
            $this->configureCatalogue($loader, $container, $config['catalogue'] ?? []);
            $loader->load('catalogue/services.xml');
        } elseif ('yml' === $config['source']) {
            $this->configureYaml($loader, $container, $config['yml'] ?? []);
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

    private function configureYaml(XmlFileLoader $loader, ContainerBuilder $container, array $config): void
    {
        $loader->load('yaml/services.xml');

        if (!$config['src_dir'] ?? null) {
            throw new \InvalidArgumentException('You must specify "src_dir" for "yml" source');
        }

        $container
            ->getDefinition(YamlTranslationManager::class)
            ->setArgument('$sourceDir', $config['src_dir']);
    }

    private function configureCatalogue(XmlFileLoader $loader, ContainerBuilder $container, array $config): void
    {
        $loader->load('catalogue/services.xml');

        $container->setParameter('axioma_translation.catalogue.load_db', $config['load_db'] ?? true);

        $container
            ->getDefinition(CatalogueCacheService::class)
            ->setArgument('$cachePool', new Reference($config['cache_pool'] ?? 'cache.app'));
    }

    private function setConfigDefinition(ContainerBuilder $container, array $config): void
    {
        $definition = $container->getDefinition(Config::class);
        $definition = $definition
            ->setArgument('$filterLocales', $config['locales']['filter'])
            ->setArgument('$whiteListLocales', $config['locales']['white_list'])
            ->setArgument('$blackListLocales', $config['locales']['black_list'])
            ->setArgument('$filterDomains', $config['domains']['filter'])
            ->setArgument('$whiteListDomains', $config['domains']['white_list'])
            ->setArgument('$blackListDomains', $config['domains']['black_list'])
            ->setArgument('$layout', $config['templates']['layout']);

        $container->setDefinition(Config::class, $definition);
    }
}
