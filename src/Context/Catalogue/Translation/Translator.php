<?php

namespace Axioma\TranslationBundle\Context\Catalogue\Translation;

use Axioma\TranslationBundle\Context\Catalogue\Repository\TranslationEntityRepository;
use Axioma\TranslationBundle\Context\Shared\CacheService;
use Psr\Container\ContainerInterface;
use Symfony\Bundle\FrameworkBundle\Translation\Translator as BaseTranslator;
use Symfony\Component\Translation\Formatter\MessageFormatterInterface;

class Translator extends BaseTranslator
{
    private TranslationEntityRepository $translationRepository;
    private CacheService $cacheService;

    public function __construct(
        ContainerInterface $container,
        MessageFormatterInterface $formatter,
        string $defaultLocale,
        array $loaderIds = [],
        array $options = [],
        array $enabledLocales = [],
        TranslationEntityRepository $translationRepository,
        CacheService $cacheService
    ) {
        parent::__construct($container, $formatter, $defaultLocale, $loaderIds, $options, $enabledLocales);
        $this->translationRepository = $translationRepository;
        $this->cacheService = $cacheService;
    }

    public function warmUp(string $cacheDir): array
    {
        $this->cacheService->clearIfExpired($this->translationRepository->getLastUpdated());
        $this->addDatabaseResources();

        $databaseLocales = $this->translationRepository->getAllLocales();

        foreach ($databaseLocales as $localeToWarmUp) {
            unset($this->catalogues[$localeToWarmUp]);
            $this->loadCatalogue($localeToWarmUp);
        }

        return parent::warmUp($cacheDir);
    }

    /**
     * Add all resources available in database.
     */
    private function addDatabaseResources()
    {
        $domainsByLocale = $this->translationRepository->getAllDomainsByLocale();

        foreach ($domainsByLocale as $item) {
            $this->addResource('database', 'DB', $item['locale'], $item['domain']);
        }
    }
}
