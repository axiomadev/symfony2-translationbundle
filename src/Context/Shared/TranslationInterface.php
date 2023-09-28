<?php

namespace Axioma\TranslationBundle\Context\Shared;

use Doctrine\Common\Collections\Collection;

interface TranslationInterface
{
    public function getDomain(): string;

    public function setDomain(string $domain): TranslationInterface;

    public function getKey(): string;

    public function setKey(string $key): TranslationInterface;

    /**
     * @return LocaleTranslationInterface[]|Collection
     */
    public function getTranslations(): Collection;

    /**
     * @param LocaleTranslationInterface[]|Collection $translations
     */
    public function setTranslations(Collection $translations): TranslationInterface;

    public function addTranslation(LocaleTranslationInterface $translation): TranslationInterface;

    public function removeTranslation(LocaleTranslationInterface $translation): TranslationInterface;

    public function getTranslation(string $locale): ?LocaleTranslationInterface;

    public function setTranslationValue(string $locale, ?string $value): TranslationInterface;

    public function getTranslationValue(string $locale): ?string;
    public function getLocales(): array;
}
