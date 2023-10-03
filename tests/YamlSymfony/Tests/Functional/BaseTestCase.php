<?php

namespace Axioma\TranslationBundle\Tests\YamlSymfony\Tests\Functional;

use Axioma\TranslationBundle\Tests\YamlSymfony\AppKernel;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BaseTestCase extends WebTestCase
{
    static protected function createKernel(array $options = array()): AppKernel
    {
        return new AppKernel();
    }
}
