<?php

namespace Axioma\TranslationBundle\Tests\CatalogueSymfony\Tests\Functional;

require_once __DIR__.'/../../AppKernel.php';

use Axioma\TranslationBundle\Context\Catalogue\CatalogueCacheServiceInterface;
use Axioma\TranslationBundle\Context\Shared\CacheService;
use Axioma\TranslationBundle\Context\Shared\Manager\TranslationManagerInterface;
use Axioma\TranslationBundle\Tests\CatalogueSymfony\AppKernel;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class CatalogueManagerTest extends KernelTestCase
{
    protected static function createKernel(array $options = []): AppKernel
    {
        return new AppKernel();
    }

    public function setUp(): void
    {
        parent::setUp();

        self::getContainer()->get(CatalogueCacheServiceInterface::class)->clear();
        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $repository = self::getContainer()->get('axioma.translation.repository');
        $translations = $repository->findAll();
        foreach ($translations as $translation) {
            $em->remove($translation);
        }

        $em->flush();
    }

    public function tearDown(): void
    {
        parent::tearDown();

        self::getContainer()->get(CatalogueCacheServiceInterface::class)->clear();
        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $repository = self::getContainer()->get('axioma.translation.repository');
        $translations = $repository->findAll();
        foreach ($translations as $translation) {
            $em->remove($translation);
        }

        $em->flush();
    }

    public function testManager(): void
    {
        $domain = 'test.domain';
        $locale = 'testlocale';
        $key = 'test.key';

        $manager = self::getContainer()->get(TranslationManagerInterface::class);

        $manager->init();
        $manager->addTranslation($domain, $locale, $key, 'test');
        $translation = $manager->getTranslation($domain, $key);

        $this->assertNotNull($translation);
        $this->assertEquals('test.key', $translation->getKey());
        $this->assertEquals($domain, $translation->getDomain());
        $this->assertEquals('test', $translation->getTranslationValue($locale));
        $this->assertCount(1, $translation->getLocales());

        $manager->updateTranslation($domain, $locale, $key, 'test2');

        $translation = $manager->getTranslation($domain, $key);

        $this->assertNotNull($translation);
        $this->assertEquals($key, $translation->getKey());
        $this->assertEquals($domain, $translation->getDomain());
        $this->assertEquals('test2', $translation->getTranslationValue($locale));
        $this->assertCount(1, $translation->getLocales());
    }
}
