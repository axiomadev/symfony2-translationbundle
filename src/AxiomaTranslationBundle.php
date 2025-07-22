<?php

namespace Axioma\TranslationBundle;

use Axioma\TranslationBundle\DependencyInjection\Compiler\AddEventAliasesPass;
use Axioma\TranslationBundle\DependencyInjection\Compiler\TranslatorPass;
use Axioma\TranslationBundle\DependencyInjection\Extension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class AxiomaTranslationBundle extends Bundle
{
    public function getContainerExtension(): Extension
    {
        return new Extension();
    }

    /**
     * Configure the Symfony 5 directory structure
     * TODO: #symfony61 Remove this method and extend from AbstractBundle
     *
     * @return string
     */
    public function getPath(): string
    {
        if (null === $this->path) {
            $reflected = new \ReflectionObject($this);
            $this->path = \dirname($reflected->getFileName(), 2);
        }

        return $this->path;
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new TranslatorPass());
        $container->addCompilerPass(new AddEventAliasesPass());
    }
}
