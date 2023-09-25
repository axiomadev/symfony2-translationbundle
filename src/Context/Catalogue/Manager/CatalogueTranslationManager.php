<?php

namespace Axioma\TranslationBundle\Context\Catalogue\Manager;

use Axioma\TranslationBundle\Context\Shared\Config;
use Axioma\TranslationBundle\Context\Shared\Manager\TranslationManagerInterface;
use Axioma\TranslationBundle\Context\Shared\Translation;
use Axioma\TranslationBundle\Context\Shared\TranslationInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\HttpKernel\CacheWarmer\WarmableInterface;
use Symfony\Component\Translation\MessageCatalogueInterface;
use Symfony\Component\Translation\TranslatorBagInterface;

class CatalogueTranslationManager implements TranslationManagerInterface
{
    protected TranslatorBagInterface $translator;
    protected Config $config;

    public function __construct(TranslatorBagInterface $translator, Config $config)
    {
        $this->translator = $translator;
        $this->config = $config;
    }

    public function init()
    {
        if ($this->translator instanceof WarmableInterface) {
            $this->translator->warmUp('');
        }
    }

    public function getCollection(): Collection
    {
        $translations = [];

        foreach ($this->translator->getCatalogues() as $localeData) {
            $locale = $localeData->getLocale();
            if ($this->config->isFilterLocales()) {
                $whiteListLocales = $this->config->getWhiteListLocales();
                $blackListLocales = $this->config->getBlackListLocales();

                if ($whiteListLocales && !in_array($locale, $whiteListLocales, true)) {
                    continue;
                }

                if ($blackListLocales && in_array($locale, $blackListLocales, true)) {
                    continue;
                }
            }

            foreach ($localeData->all() as $domain => $messages) {
                if (str_ends_with($domain, MessageCatalogueInterface::INTL_DOMAIN_SUFFIX)) {
                    $domain = substr($domain, 0, -\strlen(MessageCatalogueInterface::INTL_DOMAIN_SUFFIX));
                }

                if ($this->config->isFilterDomains()) {
                    $whiteListDomain = $this->config->getWhiteListDomains();
                    $blackListDomain = $this->config->getBlackListDomains();

                    if ($whiteListDomain && !in_array($domain, $whiteListDomain, true)) {
                        continue;
                    }

                    if ($blackListDomain && in_array($domain, $blackListDomain, true)) {
                        continue;
                    }
                }

                $translations[$domain] = $translations[$domain] ?? [];
                foreach ($messages as $key => $value) {
                    $translations[$domain][$key] = $translations[$domain][$key] ?? (new Translation())
                        ->setDomain($domain)
                        ->setKey($key);

                    /** @var TranslationInterface $translation */
                    $translation = $translations[$domain][$key];
                    $translation->setTranslationValue($locale, $value);
                }
            }
        }

        $return = [];
        array_walk_recursive($translations, function (TranslationInterface $a) use (&$return) {
            $return[] = $a;
        });

        return new ArrayCollection($return);
    }

    public function addTranslation(string $domain, string $locale, string $key, string $value): void
    {
        throw new RuntimeException('Not implemented');
    }

    public function updateTranslation(string $domain, string $locale, string $key, string $value)
    {
        throw new RuntimeException('Not implemented');
    }

    public function removeTranslation(string $domain, string $key, ?string $locale = null)
    {
        throw new RuntimeException('Not implemented');
    }

    public function dumpAllTranslations($callback = null)
    {
        throw new RuntimeException('Not implemented');
    }

    public function hasTranslation(string $domain, string $locale, string $key): bool
    {
        throw new RuntimeException('Not implemented');
    }

    public function addTranslations(string $domain, string $key, array $locales): void
    {
        throw new RuntimeException('Not implemented');
    }

    public function getTranslation(string $domain, string $key): ?TranslationInterface
    {
        throw new RuntimeException('Not implemented');
    }
}
