<?php

namespace Axioma\TranslationBundle\Tests\YamlSymfony;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel;

class AppKernel extends Kernel
{
    use MicroKernelTrait;

    public function __construct()
    {
        parent::__construct('test', true);
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/YamlAxiomaTranslationBundle/log';
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/YamlAxiomaTranslationBundle/cache';
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }
}
