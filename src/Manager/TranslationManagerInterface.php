<?php

namespace Axioma\TranslationBundle\Manager;

interface TranslationManagerInterface
{
    public function init();
    public function addTranslation(string $key, array $locales): void;
    public function getMergedCollection(): array;
    public function updateTranslation(string $key, string $locale, string $value);
    public function removeTranslation(string $key);
    public function dumpAllTranslations(callable $callback = null);
}
