<?php

namespace Axioma\TranslationBundle\Context\Shared;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Translation implements TranslationInterface
{
    private string $domain;
    private string $key;
    private Collection $translations;

    public function __construct()
    {
        $this->translations = new ArrayCollection();
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function setDomain(string $domain): TranslationInterface
    {
        $this->domain = $domain;

        return $this;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function setKey(string $key): TranslationInterface
    {
        $this->key = $key;

        return $this;
    }

    public function getTranslations(): Collection
    {
        return $this->translations;
    }

    public function setTranslations(Collection $translations): TranslationInterface
    {
        $this->translations = $translations;

        return $this;
    }

    public function addTranslation(LocaleTranslationInterface $translation): TranslationInterface
    {
        if (!$this->translations->contains($translation)) {
            $this->translations->set($translation->getLocale(), $translation);
        }

        return $this;
    }

    public function removeTranslation(LocaleTranslationInterface $translation): TranslationInterface
    {
        $this->translations->removeElement($translation);

        return $this;
    }

    public function getTranslation(string $locale): ?LocaleTranslationInterface
    {
        return $this->translations->get($locale);
    }

    public function setTranslationValue(string $locale, ?string $value): TranslationInterface
    {
        $translation = $this->getTranslation($locale);

        if (null === $value) {
            if (null !== $translation) {
                $this->removeTranslation($translation);
            }

            return $this;
        }

        if (null === $translation = $this->getTranslation($locale)) {
            $translation = new LocaleTranslation();
            $translation->setLocale($locale);
            $this->addTranslation($translation);
        }
        $translation->setValue($value);

        return $this;
    }

    public function getTranslationValue(string $locale): ?string
    {
        if (null !== $translation = $this->getTranslation($locale)) {
            return $translation->getValue();
        }

        return null;
    }

    public function getLocales(): array
    {
        $locales = [];
        foreach ($this->translations as $translation) {
            $locales[] = $translation->getLocale();
        }

        return $locales;
    }
}
