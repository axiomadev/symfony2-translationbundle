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

    public function getCollection(): array
    {
        return [];
    }

    public function addTranslation(string $catalogue, string $locale, string $key, string $value): void
    {
        throw new RuntimeException('Not implemented');
    }

    public function updateTranslation(string $catalogue, string $locale, string $key, string $value)
    {
        throw new RuntimeException('Not implemented');
    }

    public function removeTranslation(string $catalogue, string $key, ?string $locale = null)
    {
        throw new RuntimeException('Not implemented');
    }

    public function dumpAllTranslations($callback = null)
    {
        throw new RuntimeException('Not implemented');
    }

    public function hasTranslation(string $catalogue, string $locale, string $key): bool
    {
        throw new RuntimeException('Not implemented');
    }

    public function addTranslations(string $catalogue, string $key, array $locales): void
    {
        throw new RuntimeException('Not implemented');
    }

    public function getTranslation(string $catalogue, string $locale, string $key): string
    {
        throw new RuntimeException('Not implemented');
    }
}
