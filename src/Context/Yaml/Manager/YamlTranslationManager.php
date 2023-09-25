<?php

namespace Axioma\TranslationBundle\Context\Yaml\Manager;

use Axioma\TranslationBundle\Context\Shared\CacheService;
use Axioma\TranslationBundle\Context\Shared\Config;
use Axioma\TranslationBundle\Context\Shared\Event\PersistencePersistEvent;
use Axioma\TranslationBundle\Context\Shared\Event\PersistenceRemoveEvent;
use Axioma\TranslationBundle\Context\Shared\Event\PersistenceUpdateEvent;
use Axioma\TranslationBundle\Context\Shared\Manager\TranslationManagerInterface;
use Axioma\TranslationBundle\Context\Shared\Translation;
use Axioma\TranslationBundle\Context\Shared\TranslationInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Dumper;
use Symfony\Component\Yaml\Parser;

class YamlTranslationManager implements TranslationManagerInterface
{
    public Collection $collection;
    protected EventDispatcherInterface $eventDispatcher;
    protected Config $config;
    protected CacheService $cacheService;
    protected string $projectDir;
    protected Parser $yaml;

    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        Config $config,
        CacheService $cacheService,
        string $projectDir
    ) {
        $this->eventDispatcher = $eventDispatcher;
        $this->config = $config;
        $this->cacheService = $cacheService;
        $this->projectDir = $projectDir;
        $this->yaml = new Parser();
        $this->collection = new ArrayCollection();
    }

    public function addTranslation(string $domain, string $locale, string $key, string $value): void
    {
        $this->addTranslationInternal($domain, $locale, $key, $value);

        $this->cacheService->clear();
    }

    public function addTranslations(string $domain, string $key, array $locales): void
    {
        foreach ($locales as $locale => $value) {
            $this->addTranslationInternal($domain, $locale, $key, $value);
        }

        $this->cacheService->clear();
    }

    public function hasTranslation(string $domain, string $locale, string $key): bool
    {
        if (!$domain) {
            throw new \InvalidArgumentException('Domain is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$locale) {
            throw new \InvalidArgumentException('Locale is required');
        }

        $translation = $this->getTranslation($domain, $key);

        return $translation && $translation->getTranslationValue($locale) !== null;
    }

    public function getTranslation(string $domain, string $key): ?TranslationInterface
    {
        return $this
            ->collection
            ->filter(function (TranslationInterface $translation) use ($domain, $key) {
                return $domain === $translation->getDomain() &&
                    $key === $translation->getKey();
            })
            ->first() ?: null;
    }

    public function getCollection(): Collection
    {
        return $this->collection;
    }

    public function updateTranslation(string $domain, string $locale, string $key, string $value)
    {
        if (!$domain) {
            throw new \InvalidArgumentException('Domain is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$locale) {
            throw new \InvalidArgumentException('Locale is required');
        }

        if (!$this->hasTranslation($domain, $locale, $key)) {
            return;
        }

        $this
            ->getTranslation($domain, $key)
            ->setTranslationValue($locale, $value);
        $this->updateLocaleDataTranslations($domain, $locale);

        $event = new PersistenceUpdateEvent($domain, $locale, $key, $value);
        $this->eventDispatcher->dispatch($event, PersistenceUpdateEvent::TYPE_POST_UPDATE);

        $this->cacheService->clear();
    }

    public function removeTranslation(string $domain, string $key, ?string $locale = null)
    {
        if (!$domain) {
            throw new \InvalidArgumentException('Domain is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$translation = $this->getTranslation($domain, $key)) {
            return;
        }

        $locales = $locale ? [$locale] : $translation->getLocales();
        foreach ($locales as $locale) {
            $this->removeTranslationInternal($domain, $locale, $key);
        }

        if (!$translation->getLocales()) {
            $this->collection->removeElement($translation);
        }

        $this->cacheService->clear();
    }

    public function dumpAllTranslations(callable $callback = null)
    {
        $this->init();

        $domains = $this->collection->map(function (TranslationInterface $translation) {
            return [$translation->getDomain() => $translation->getLocales()];
        })->toArray();
        $domains = array_merge_recursive(...$domains);
        $domains = array_map('array_unique', $domains);

        foreach ($domains as $domain => $locales) {
            foreach ($locales as $locale) {
                if (is_callable($callback)) {
                    $callback($domain, $locale, $this->getFileName($domain, $locale));
                }
                $this->updateLocaleDataTranslations($domain, $locale);
            }
        }
    }

    public function init()
    {
        if ($translationFiles = $this->getTranslationsFiles()) {
            $this->collection = new ArrayCollection($this->getParsedTranslationsFiles($translationFiles));
        }
    }

    private function removeTranslationInternal(string $domain, string $locale, string $key)
    {
        if (!$domain) {
            throw new \InvalidArgumentException('Domain is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$locale) {
            throw new \InvalidArgumentException('Locale is required');
        }

        if (!$this->hasTranslation($domain, $locale, $key)) {
            return;
        }

        $this->getTranslation($domain, $key)->setTranslationValue($locale, null);
        $this->updateLocaleDataTranslations($domain, $locale);

        $event = new PersistenceRemoveEvent($domain, $locale, $key);
        $this->eventDispatcher->dispatch($event, PersistenceRemoveEvent::TYPE_POST_REMOVE);
    }

    private function addTranslationInternal(string $domain, string $locale, string $key, string $value)
    {
        if (!$domain) {
            throw new \InvalidArgumentException('Domain is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$locale) {
            throw new \InvalidArgumentException('Locale is required');
        }

        if (!$translation = $this->getTranslation($domain, $key)) {
            $translation = (new Translation())
                ->setKey($key)
                ->setDomain($domain);
            $this->collection->add($translation);
        }

        $translation->setTranslationValue($locale, $value);
        $this->updateLocaleDataTranslations($domain, $locale);

        $event = new PersistencePersistEvent($domain, $locale, $key, $value);
        $this->eventDispatcher->dispatch($event, PersistencePersistEvent::TYPE_POST_PERSIST);
    }

    private function updateLocaleDataTranslations(string $domain, string $locale)
    {
        /** @var TranslationInterface[] $translations */
        $translations = $this
            ->collection
            ->filter(function (TranslationInterface $translation) use ($domain, $locale) {
                return $domain === $translation->getDomain() && null !== $translation->getTranslationValue($locale);
            });

        $translationsData = [];
        foreach ($translations as $translation) {
            $translationsData[$translation->getKey()] = $translation->getTranslationValue($locale);
        }

        if ($translationsData) {
            $dumper = new Dumper();
            $yamlDumper = $dumper->dump($translationsData, 1);

            file_put_contents($this->getFileName($domain, $locale), $yamlDumper);
        }
    }

    private function getTranslationsFiles(): array
    {
        $files = [];

        $addFiles = function ($finder) use (&$files) {
            $finder->sortByName();

            if (iterator_count($finder)) {
                foreach ($finder as $file) {
                    $files[] = $file->getRealpath();
                }
            }
        };

        $addFiles(
            (new Finder())->files()->in($this->config->getSourceDir())->exclude('config')->name(
                '*.yml.source'
            )->followLinks()
        );
        $addFiles(
            (new Finder())->files()->in($this->projectDir.'/translations')->name('*.yml.source')->followLinks()
        );

        $translationFileFilter = function (\SplFileInfo $file) {
            return 2 === substr_count($file->getBasename(), '.') && preg_match('/\.\w+$/', $file->getBasename());
        };

        $addFiles(
            (new Finder())->files()->in($this->config->getSourceDir())->exclude('config')->name('*.yml')->filter(
                $translationFileFilter
            )->followLinks()
        );
        $addFiles(
            (new Finder())->files()->in($this->projectDir.'/translations')->name('*.yml')->filter(
                $translationFileFilter
            )->followLinks()
        );

        return $files;
    }

    private function getParsedTranslationsFiles(array $files): array
    {
        $translations = [];

        foreach ($files as $filePath) {
            if (!file_get_contents($filePath)) {
                continue;
            }
            [$domain, $locale, $type] = explode('.', basename($filePath));

            if ('yml' !== $type) {
                continue;
            }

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

            $values = $this->yaml->parse(file_get_contents($filePath));

            foreach ($values as $key => $value) {
                $uniqueKey = sprintf('[%s][%s]', $domain, $key);

                $translations[$uniqueKey] = $translations[$uniqueKey] ?? (new Translation())
                    ->setDomain($domain)
                    ->setKey($key);

                $translations[$uniqueKey]->setTranslationValue($locale, $value);
            }
        }

        return array_values($translations);
    }

    private function getFileName(string $domain, string $locale): string
    {
        return implode(DIRECTORY_SEPARATOR, [
            rtrim($this->projectDir, DIRECTORY_SEPARATOR),
            'translations',
            implode('.', [$domain, $locale, 'yml']),
        ]);
    }
}
