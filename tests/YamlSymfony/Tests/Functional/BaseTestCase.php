<?php

namespace Axioma\TranslationBundle\Tests\YamlSymfony\Tests\Functional;

use Axioma\TranslationBundle\Tests\YamlSymfony\AppKernel;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BaseTestCase extends WebTestCase
{
    protected static function createKernel(array $options = []): AppKernel
    {
        return new AppKernel();
    }
}
