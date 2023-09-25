<?php

namespace Axioma\TranslationBundle\Tests\Functional;

use Axioma\TranslationBundle\Context\Shared\CacheService;
use Axioma\TranslationBundle\Context\Shared\Config;
use Axioma\TranslationBundle\Context\Yaml\Manager\YamlTranslationManager;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Parser;

class TranslationTest extends BaseTestCase
{
    public function testTranslationsDump()
    {
        static::bootKernel();

        $rootDir = sys_get_temp_dir().'/AxiomaTranslationBundleTestRoot';
        $srcDir = __DIR__.'/TestBundle';
        $translationsPath = $rootDir.'/translations';

        if (file_exists($translationsPath)) {
            $dir = dir($translationsPath);
            while ($file = $dir->read()) {
                if ($file == '.' || $file == '..') {
                    continue;
                }
                unlink($translationsPath.DIRECTORY_SEPARATOR.$file);
            }
            $dir->close();
            rmdir($translationsPath);
        }

        $fs = new Filesystem();
        foreach ((new Finder())->files()->in(__DIR__.'/translations')->followLinks() as $file) {
            $fs->copy($file->getRealPath(), $rootDir.'/translations/'.$file->getFilename(), true);
            $this->assertTrue(file_exists($rootDir.'/translations/'.$file->getFilename()));
        }

        $config = new Config(
            $srcDir,
            [],
            false,
            [],
            [],
            false,
            [],
            []
        );

        $eventDispatcher = new EventDispatcher();

        $service = new YamlTranslationManager(
            $eventDispatcher,
            $config,
            new CacheService($eventDispatcher, $config, $rootDir),
            $rootDir
        );
        $service->dumpAllTranslations();

        $messagesEnFile = $rootDir.'/translations/messages.en.yml';
        $messagesRuFile = $rootDir.'/translations/messages.ru.yml';
        $validatorsEnFile = $rootDir.'/translations/validators.en.yml';
        $validatorsRuFile = $rootDir.'/translations/validators.ru.yml';

        $this->assertTrue(file_exists($messagesEnFile));
        $this->assertTrue(file_exists($messagesRuFile));
        $this->assertTrue(file_exists($validatorsEnFile));
        $this->assertTrue(file_exists($validatorsRuFile));

        $parser = new Parser();

        $messagesEn = $validatorsEn = $messagesRu = $validatorsRu = [];
        $updateContent = function () use (
            $parser,
            &$messagesEn,
            &$validatorsEn,
            &$messagesRu,
            &$validatorsRu,
            $messagesEnFile,
            $messagesRuFile,
            $validatorsEnFile,
            $validatorsRuFile
        ) {
            $messagesEn = $parser->parse(file_get_contents($messagesEnFile));
            $validatorsEn = $parser->parse(file_get_contents($validatorsEnFile));
            $messagesRu = $parser->parse(file_get_contents($messagesRuFile));
            $validatorsRu = $parser->parse(file_get_contents($validatorsRuFile));
        };

        $updateContent();

        // Test application translation sources have priority
        $this->assertEquals('en. test message app root', $messagesEn['test.message']);
        $this->assertEquals('en. test message2 TestBundle', $messagesEn['test.message2']);

        // Test translations that not present in sources are not rewriting
        $this->assertEquals('333 app root', $messagesRu['test.message3']);

        // Test translation catalogues are in separate files
        $this->assertEquals('en. test validator app root', $validatorsEn['test.validator']);


        // Test add translation
        $service->addTranslations('messages', 'phpunit_test', ['ru' => 'test test test']);
        $updateContent();
        // Ensure ru translation added to all catalogues, en translations unchanged
        $this->assertEquals('test test test', $messagesRu['phpunit_test']);
        $this->assertFalse(array_key_exists('phpunit_test', $messagesEn));
        $this->assertFalse(array_key_exists('phpunit_test', $validatorsRu));
        $this->assertFalse(array_key_exists('phpunit_test', $validatorsEn));

        // Test update translation
        $service->updateTranslation('messages', 'ru', 'phpunit_test', 'test ru');
        $service->updateTranslation('messages', 'en', 'phpunit_test', 'test en');
        $updateContent();

        // Ensure ru and en translation updated in all catalogues
        $this->assertEquals('test ru', $messagesRu['phpunit_test']);
        $this->assertFalse(array_key_exists('phpunit_test', $messagesEn));
        $this->assertFalse(array_key_exists('phpunit_test', $validatorsRu));
        $this->assertFalse(array_key_exists('phpunit_test', $validatorsEn));


        // Test remove translation
        $service->addTranslations('messages', 'phpunit_test', ['en' => 'test test test']);
        $service->removeTranslation('messages', 'phpunit_test');
        $updateContent();

        $this->assertFalse(array_key_exists('phpunit_test', $messagesRu));
        $this->assertFalse(array_key_exists('phpunit_test', $messagesEn));
        $this->assertFalse(array_key_exists('phpunit_test', $validatorsRu));
        $this->assertFalse(array_key_exists('phpunit_test', $validatorsEn));

        $service->addTranslations('messages', 'phpunit_test', ['ru' => 'test test test', 'en' => 'test test test']);
        $service->removeTranslation('messages', 'phpunit_test', 'ru');
        $updateContent();

        $this->assertFalse(array_key_exists('phpunit_test', $messagesRu));
        $this->assertEquals('test test test', $messagesEn['phpunit_test']);
        $this->assertFalse(array_key_exists('phpunit_test', $validatorsRu));
        $this->assertFalse(array_key_exists('phpunit_test', $validatorsEn));
    }
}
