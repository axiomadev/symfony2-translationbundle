<?php

namespace Axioma\TranslationBundle\Tests\YamlSymfony\Tests\Functional;

require_once __DIR__.'/../../AppKernel.php';

use Axioma\TranslationBundle\Tests\YamlSymfony\AppKernel;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BaseTestCase extends WebTestCase
{
    static protected function createKernel(array $options = []): AppKernel
    {
        return new AppKernel();
    }
}
