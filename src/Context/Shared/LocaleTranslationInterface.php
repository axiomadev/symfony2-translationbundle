<?php

namespace Axioma\TranslationBundle\Context\Shared;

interface LocaleTranslationInterface
{
    public function getLocale(): string;

    public function setLocale(string $locale): LocaleTranslationInterface;

    public function getValue(): string;

    public function setValue(string $value): LocaleTranslationInterface;
}
