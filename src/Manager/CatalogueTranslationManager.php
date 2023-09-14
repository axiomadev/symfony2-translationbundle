<?php

namespace Axioma\TranslationBundle\Manager;

use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\Translation\MessageCatalogue;
use Symfony\Component\Translation\TranslatorBagInterface;

class CatalogueTranslationManager implements TranslationManagerInterface
{
    protected TranslatorBagInterface $translator;

    public function __construct(TranslatorBagInterface $translator)
    {
        $this->translator = $translator;
    }

    public function init()
    {
    }

    public function getMergedCollection(): array
    {
        $merged = [];

        /** @var MessageCatalogue $catalogue */
        foreach ($this->translator->getCatalogues() as $catalogue) {
            $locale = $catalogue->getLocale();

            foreach ($catalogue->all() as $collection) {
                if (!array_key_exists($locale, $merged)) {
                    $merged[$locale] = ['entries' => []];
                }

                $merged[$locale]['entries'] = array_merge($merged[$locale]['entries'], $collection);
            }
        }

        return $merged;
    }

    public function addTranslation(string $key, array $locales): void
    {
        throw new RuntimeException('Not implemented');
    }

    public function updateTranslation(string $key, string $locale, string $value)
    {
        throw new RuntimeException('Not implemented');
    }

    public function removeTranslation($key)
    {
        throw new RuntimeException('Not implemented');
    }

    public function dumpAllTranslations($callback = null)
    {
        throw new RuntimeException('Not implemented');
    }
}
