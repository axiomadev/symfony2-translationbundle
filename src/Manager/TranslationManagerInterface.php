<?php

namespace Axioma\TranslationBundle\Manager;

interface TranslationManagerInterface
{
    public function init();
    public function addTranslations(string $catalogue, string $key, array $locales): void;
    public function addTranslation(string $catalogue, string $locale, string $key, string $value): void;
    public function hasTranslation(string $catalogue, string $locale, string $key): bool;
    public function getTranslation(string $catalogue, string $locale, string $key): string;
    public function getCollection(): array;
    public function updateTranslation(string $catalogue, string $locale, string $key, string $value);
    public function removeTranslation(string $catalogue, string $key, ?string $locale = null);
    public function dumpAllTranslations(callable $callback = null);
}
