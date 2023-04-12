<?php

namespace Axioma\TranslationBundle;

use Axioma\TranslationBundle\DependencyInjection\AxiomaTranslationExtension;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Class AxiomaTranslationBundle
 *
 * @package Axioma\TranslationBundle
 */
class AxiomaTranslationBundle extends Bundle
{
    public function getContainerExtension()
    {
        return new AxiomaTranslationExtension();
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
}
