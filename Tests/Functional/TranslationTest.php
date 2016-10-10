<?php

namespace Axioma\TranslationBundle\Tests\Functional;

use Axioma\TranslationBundle\Listener\TranslationRequestListener;
use Symfony\Component\Translation\Translator;

class TranslationTest extends BaseTestCase
{
    public function testTranschoiceWhenTranslationNotYetExtracted()
    {
        /*$client = $this->createClient();
        $client->request('GET', '/apples/view');
        $response = $client->getResponse();

        $this->assertEquals(200, $response->getStatusCode(), substr($response, 0, 2000));
        $this->assertEquals("There are 5 apples\n\nThere are 5 apples", $response->getContent());*/
    }

    /**
     * @return TranslationRequestListener
     */
    public function getTranslationService()
    {
        static::bootKernel(array());

        return static::$kernel->getContainer()->get('axioma.listener.translations');
    }

    public function testTranslationsSourceHandling()
    {
        $service = $this->getTranslationService();

        dump($service->getParsedTranslationsFiles($service->getTranslationsFiles()));

        /** @var Translator $translator */
        $translator = static::$kernel->getContainer()->get('translator');

        /*$this->assertEquals('en. test message app root', */$translator->trans('test.message', array(), 'messages', 'en');
        /*$this->assertEquals('ru. test validator app root', */$translator->trans('test.validator', array(), 'validator', 'ru');
        /*$this->assertEquals('ru. test message2 app root', */$translator->trans('test.message2', array(), 'messages', 'ru');
        /*$this->assertEquals('en. test validator2 app root', */$translator->trans('test.validator2', array(), 'validator', 'en');
    }

    public function testTranslationsSaveCorrectly()
    {
        $service = $this->getTranslationService();
    }
}