<?php

namespace Axioma\TranslationBundle\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BaseTestCase extends WebTestCase
{
    static protected function createKernel(array $options = array()): AppKernel
    {
        return new AppKernel();
    }
}
