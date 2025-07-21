<?php

namespace Axioma\TranslationBundle\Context\Catalogue\Manager;

use Axioma\TranslationBundle\Context\Catalogue\Repository\TranslationEntityRepository;
use Axioma\TranslationBundle\Context\Shared\Config;
use Axioma\TranslationBundle\Context\Shared\Event\PersistencePersistEvent;
use Axioma\TranslationBundle\Context\Shared\Event\PersistenceRemoveEvent;
use Axioma\TranslationBundle\Context\Shared\Event\PersistenceUpdateEvent;
use Axioma\TranslationBundle\Context\Shared\Event\TranslationEvents;
use Axioma\TranslationBundle\Context\Shared\Manager\TranslationManagerInterface;
use Axioma\TranslationBundle\Context\Shared\Translation;
use Axioma\TranslationBundle\Context\Shared\TranslationInterface;
use Axioma\TranslationBundle\Entity\TranslationEntity;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\CacheWarmer\WarmableInterface;
use Symfony\Component\Translation\MessageCatalogueInterface;
use Symfony\Component\Translation\TranslatorBagInterface;

class CatalogueTranslationManager implements TranslationManagerInterface
{
    protected TranslatorBagInterface $translator;
    protected Config $config;
    private EventDispatcherInterface $eventDispatcher;
    private TranslationEntityRepository $translationRepository;
    private EntityManagerInterface $entityManager;
    private ArrayCollection $collection;

    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        TranslatorBagInterface $translator,
        Config $config,
        TranslationEntityRepository $translationRepository,
        EntityManagerInterface $entityManager
    ) {
        $this->eventDispatcher = $eventDispatcher;
        $this->translator = $translator;
        $this->config = $config;
        $this->translationRepository = $translationRepository;
        $this->entityManager = $entityManager;
    }

    public function init(): void
    {
        if ($this->translator instanceof WarmableInterface) {
            $this->translator->warmUp('');
        }

        $this->loadCollection();
    }

    public function getCollection(): Collection
    {
        return $this->collection;
    }

    public function addTranslation(string $domain, string $locale, string $key, string $value): void
    {
        $translationEntity = $this->translationRepository->findOneBy([
            'domain' => $domain,
            'locale' => $locale,
            'key' => $key,
        ]);
        $translationEntity = $translationEntity ?: (new TranslationEntity())
            ->setDomain($domain)
            ->setLocale($locale)
            ->setKey($key);

        $translationEntity->setValue($value);

        $this->entityManager->persist($translationEntity);
        $this->entityManager->flush();

        $event = new PersistencePersistEvent($domain, $locale, $key, $value);
        $this->eventDispatcher->dispatch($event, TranslationEvents::POST_PERSIST);
    }

    public function updateTranslation(string $domain, string $locale, string $key, string $value): void
    {
        $translationEntity = $this->translationRepository->findOneBy([
            'domain' => $domain,
            'locale' => $locale,
            'key' => $key,
        ]);

        if (!$translationEntity) {
            return;
        }

        $translationEntity->setValue($value);

        $this->entityManager->persist($translationEntity);
        $this->entityManager->flush();

        $event = new PersistenceUpdateEvent($domain, $locale, $key, $value);
        $this->eventDispatcher->dispatch($event, TranslationEvents::POST_UPDATE);
    }

    public function removeTranslation(string $domain, string $key, ?string $locale = null): void
    {
        $criteria = [
            'domain' => $domain,
            'key' => $key,
        ];

        if (null !== $locale) {
            $criteria['locale'] = $locale;
        }

        $translationEntities = $this->translationRepository->findBy($criteria);

        foreach ($translationEntities as $translationEntity) {
            $this->entityManager->remove($translationEntity);
        }
        $this->entityManager->flush();

        $event = new PersistenceRemoveEvent($domain, $locale, $key);
        $this->eventDispatcher->dispatch($event, TranslationEvents::POST_REMOVE);
    }

    public function dumpAllTranslations($callback = null): void
    {
        throw new RuntimeException('Not implemented');
    }

    public function hasTranslation(string $domain, string $locale, string $key): bool
    {
        return $this->translationRepository->count([
                'domain' => $domain,
                'locale' => $locale,
                'key' => $key,
        ]) > 0;
    }

    public function addTranslations(string $domain, string $key, array $locales): void
    {
        foreach ($locales as $locale => $value) {
            $this->addTranslationInternal($domain, $locale, $key, $value);
        }
    }

    public function getTranslation(string $domain, string $key): ?TranslationInterface
    {
        return $this->collection->filter(
            fn(TranslationInterface $translation): bool =>
                $domain === $translation->getDomain() && $key === $translation->getKey()
        )->first() ?: null;
    }

    private function addTranslationInternal(string $domain, string $locale, string $key, string $value): void
    {
        $translationEntity = $this->translationRepository->findOneBy([
            'domain' => $domain,
            'locale' => $locale,
            'key' => $key,
        ]);
        $translationEntity = $translationEntity ?: (new TranslationEntity())
            ->setDomain($domain)
            ->setLocale($locale)
            ->setKey($key);

        $translationEntity->setValue($value);

        $this->entityManager->persist($translationEntity);
        $this->entityManager->flush();

        $event = new PersistencePersistEvent($domain, $locale, $key, $value);
        $this->eventDispatcher->dispatch($event, TranslationEvents::POST_PERSIST);
    }

    private function loadCollection(): void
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
                if ($this->isSkipDomain($domain)) {
                    continue;
                }

                foreach ($messages as $key => $value) {
                    $messageDomain = $domain;
                    if ($localeData->has($key, $domain.MessageCatalogueInterface::INTL_DOMAIN_SUFFIX)) {
                        $messageDomain = $domain.MessageCatalogueInterface::INTL_DOMAIN_SUFFIX;
                        $value = $localeData->get($key, $domain.MessageCatalogueInterface::INTL_DOMAIN_SUFFIX);
                    }

                    $translations[$messageDomain] ??= [];
                    $translations[$messageDomain][$key] ??= (new Translation())
                        ->setDomain($messageDomain)
                        ->setKey($key);

                    $translation = $translations[$messageDomain][$key];
                    $translation->setTranslationValue($locale, $value);
                }
            }
        }

        $return = [];
        array_walk_recursive($translations, function (TranslationInterface $a) use (&$return): void {
            $return[] = $a;
        });

        uasort(
            $return,
            function (TranslationInterface $translation1, TranslationInterface $translation2): int {
                $domainComparison = strcmp($translation1->getDomain(), $translation2->getDomain());

                if (0 !== $domainComparison) {
                    return $domainComparison;
                }

                return strcmp($translation1->getKey(), $translation2->getKey());
            }
        );

        $this->collection = (new ArrayCollection($return));
    }

    private function isSkipDomain(string $domain): bool
    {
        if (0 === substr_compare(
            $domain,
            MessageCatalogueInterface::INTL_DOMAIN_SUFFIX,
            -strlen(MessageCatalogueInterface::INTL_DOMAIN_SUFFIX)
        )) {
            return true;
        }

        if ($this->config->isFilterDomains()) {
            $whiteListDomain = $this->config->getWhiteListDomains();
            $blackListDomain = $this->config->getBlackListDomains();

            if ($whiteListDomain && !in_array($domain, $whiteListDomain, true)) {
                return true;
            }

            if ($blackListDomain && in_array($domain, $blackListDomain, true)) {
                return true;
            }
        }

        return false;
    }
}
