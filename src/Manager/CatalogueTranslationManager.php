<?php

namespace Axioma\TranslationBundle\Manager;

use Axioma\TranslationBundle\Event\CacheRemovedEvent;
use Axioma\TranslationBundle\Event\PersistencePersistEvent;
use Axioma\TranslationBundle\Event\PersistenceRemoveEvent;
use Axioma\TranslationBundle\Event\PersistenceUpdateEvent;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Translation\MessageCatalogue;
use Symfony\Component\Translation\MessageCatalogueInterface;
use Symfony\Component\Translation\Translator;
use Symfony\Component\Yaml\Dumper;
use Symfony\Component\Yaml\Exception\DumpException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Parser;
use Symfony\Contracts\Translation\TranslatorInterface;

class CatalogueTranslationManager implements TranslationManagerInterface
{
    /**
     * @array Locales collection
     */
    public $collection = [];
    /** @var Translator */
    protected TranslatorInterface $translator;

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    public function init()
    {
    }

    /**
     * translations by locales from all catalogues, as controller expecting
     *
     * @return array
     */
    public function getMergedCollection()
    {
        $merged = [];
        $messages = null;

        /** @var MessageCatalogue $catalogue */
        foreach ($this->translator->getCatalogues() as $catalogue) {
            $locale = $catalogue->getLocale();

            foreach ($catalogue->all() as $domain => $collection) {
                if (!array_key_exists($locale, $merged)) {
                    $merged[$locale] = ['entries' => []];
                }

                $merged[$locale]['entries'] = array_merge($merged[$locale]['entries'], $collection);
            }
        }

        return $merged;
    }
    public function addTranslation($key, array $locales)
    {
        throw new RuntimeException('Not implemented');
    }

    /**
     * @param $key
     * @param $locale
     * @param $value
     *
     * @throws DumpException
     * @throws \Exception
     */
    public function updateTranslation($key, $locale, $value)
    {
        throw new RuntimeException('Not implemented');
    }

    /**
     * @param $key
     *
     * @throws DumpException
     * @throws \Exception
     */
    public function removeTranslation($key)
    {
        throw new RuntimeException('Not implemented');
    }

    /**
     * @throws DumpException
     * @throws \Exception
     */
    public function dumpAllTranslations($callback = null)
    {
        throw new RuntimeException('Not implemented');
    }
}
