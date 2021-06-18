<?php

namespace Axioma\TranslationBundle\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;
use Symfony\Component\DependencyInjection\Loader;

/**
 * This is the class that loads and manages your bundle configuration
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class AxiomaTranslationExtension extends Extension
{
    /**
     * {@inheritDoc}
     */
    public function load(array $configs, ContainerBuilder $container)
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yml');

        $container->setParameter('axioma_translation.src_dir', $config['src_dir']);
        $this->updateTranslatorArguments($container);
    }

    private function updateTranslatorArguments(ContainerBuilder $container)
    {
        $translator = $container->findDefinition('translator.default');
        $options = $translator->getArgument(4);

        $options['resource_files'] = array_filter($options['resource_files'], function ($item) {
            return substr($item, -7) !== '.source';
        });

        $translator->replaceArgument(4, $options);
    }
}
