<?php

namespace Axioma\TranslationBundle\Context\Catalogue\Translation;

use Axioma\TranslationBundle\Context\Catalogue\CatalogueCacheServiceInterface;
use Axioma\TranslationBundle\Context\Catalogue\Repository\TranslationEntityRepository;
use Psr\Container\ContainerInterface;
use Symfony\Bundle\FrameworkBundle\Translation\Translator as BaseTranslator;
use Symfony\Component\Translation\Formatter\MessageFormatterInterface;

class Translator extends BaseTranslator
{
    private TranslationEntityRepository $translationRepository;
    private CatalogueCacheServiceInterface $cacheService;
    private bool $loadDatabaseResources;

    public function __construct(
        ContainerInterface $container,
        MessageFormatterInterface $formatter,
        string $defaultLocale,
        array $loaderIds = [],
        array $options = [],
        array $enabledLocales = [],
        ?TranslationEntityRepository $translationRepository = null,
        ?CatalogueCacheServiceInterface $cacheService = null,
        bool $loadDatabaseResources = true
    ) {
        parent::__construct($container, $formatter, $defaultLocale, $loaderIds, $options, $enabledLocales);
        assert($translationRepository instanceof TranslationEntityRepository);
        assert($cacheService instanceof CatalogueCacheServiceInterface);
        $this->translationRepository = $translationRepository;
        $this->cacheService = $cacheService;
        $this->loadDatabaseResources = $loadDatabaseResources;
    }

    public function warmUp(string $cacheDir): array
    {
        if (!$this->loadDatabaseResources) {
            return parent::warmUp($cacheDir);
        }

        $this->addDatabaseResources();

        if ($this->cacheService->isCacheExpired()) {
            $databaseLocales = $this->translationRepository->getAllLocales();

            foreach ($databaseLocales as $localeToWarmUp) {
                unset($this->catalogues[$localeToWarmUp]);
                $this->loadCatalogue($localeToWarmUp);
            }

            $this->cacheService->setTimestamp();
        }


        return parent::warmUp($cacheDir);
    }

    /**
     * Add all resources available in database.
     */
    private function addDatabaseResources(): void
    {
        $domainsByLocale = $this->translationRepository->getAllDomainsByLocale();

        foreach ($domainsByLocale as $item) {
            $this->addResource('database', 'DB', $item['locale'], $item['domain']);
        }
    }
}
