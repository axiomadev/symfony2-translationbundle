<?php

namespace Axioma\TranslationBundle\Context\Shared\Manager;

use Axioma\TranslationBundle\Context\Shared\TranslationInterface;
use Doctrine\Common\Collections\Collection;

interface TranslationManagerInterface
{
    public function init(): void;

    public function addTranslations(string $domain, string $key, array $locales): void;

    public function addTranslation(string $domain, string $locale, string $key, string $value): void;

    public function hasTranslation(string $domain, string $locale, string $key): bool;

    public function getTranslation(string $domain, string $key): ?TranslationInterface;

    /**
     * @return Collection|TranslationInterface[]
     */
    public function getCollection(): Collection;

    public function updateTranslation(string $domain, string $locale, string $key, string $value): void;

    public function removeTranslation(string $domain, string $key, ?string $locale = null): void;

    public function dumpAllTranslations(callable $callback = null): void;
}
