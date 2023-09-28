<?php

namespace Axioma\TranslationBundle\Context\Shared;

class LocaleTranslation implements LocaleTranslationInterface
{
    private string $locale;
    private string $value;

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): LocaleTranslationInterface
    {
        $this->locale = $locale;

        return $this;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): LocaleTranslationInterface
    {
        $this->value = $value;

        return $this;
    }
}
