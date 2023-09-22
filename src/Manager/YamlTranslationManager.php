<?php

namespace Axioma\TranslationBundle\Manager;

use Axioma\TranslationBundle\Event\CacheRemovedEvent;
use Axioma\TranslationBundle\Event\PersistencePersistEvent;
use Axioma\TranslationBundle\Event\PersistenceRemoveEvent;
use Axioma\TranslationBundle\Event\PersistenceUpdateEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Dumper;
use Symfony\Component\Yaml\Parser;

class YamlTranslationManager implements TranslationManagerInterface
{
    public array $collection = [];
    protected Parser $yaml;
    protected string $projectDir;
    protected string $srcDir;
    protected array $cacheDirs;
    private EventDispatcherInterface $eventDispatcher;

    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        string $projectDir,
        string $srcDir,
        array $cacheDirs = []
    ) {
        $this->eventDispatcher = $eventDispatcher;
        $this->yaml = new Parser();
        $this->projectDir = $projectDir;
        $this->srcDir = $srcDir;
        $this->cacheDirs = $cacheDirs;
    }

    public function addTranslation(string $catalogue, string $locale, string $key, string $value): void
    {
        $this->addTranslationInternal($catalogue, $locale, $key, $value);

        $this->removeCache();
    }

    public function addTranslations(string $catalogue, string $key, array $locales): void
    {
        foreach ($locales as $locale => $value) {
            $this->addTranslationInternal($catalogue, $locale, $key, $value);
        }

        $this->removeCache();
    }

    public function hasTranslation(string $catalogue, string $locale, string $key): bool
    {
        if (!$catalogue) {
            throw new \InvalidArgumentException('Catalogue is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$locale) {
            throw new \InvalidArgumentException('Locale is required');
        }

        return array_key_exists($key, $this->collection[$catalogue][$locale]['entries'] ?? []);
    }

    public function getTranslation(string $catalogue, string $locale, string $key): string
    {
        if (!$this->hasTranslation($catalogue, $locale, $key)) {
            throw new \InvalidArgumentException('Translation not found');
        }

        return $this->collection[$catalogue][$locale]['entries'][$key];
    }

    public function getCollection(): array
    {
        return $this->collection;
    }

    public function updateTranslation(string $catalogue, string $locale, string $key, string $value)
    {
        if (!$catalogue) {
            throw new \InvalidArgumentException('Catalogue is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$locale) {
            throw new \InvalidArgumentException('Locale is required');
        }

        if (!$this->hasTranslation($catalogue, $locale, $key)) {
            return;
        }

        $this->collection[$catalogue][$locale]['entries'][$key] = $value;
        $this->updateLocaleDataTranslations($this->collection[$catalogue][$locale]);

        $event = new PersistenceUpdateEvent($catalogue, $locale, $key, $value);
        $this->eventDispatcher->dispatch($event, PersistenceUpdateEvent::TYPE_POST_UPDATE);

        $this->removeCache();
    }

    public function removeTranslation(string $catalogue, string $key, ?string $locale = null)
    {
        if (!$catalogue) {
            throw new \InvalidArgumentException('Catalogue is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        $locales = $locale ? [$locale] : array_keys($this->collection[$catalogue] ?? []);

        foreach ($locales as $locale) {
            $this->removeTranslationInternal($catalogue, $locale, $key);
        }

        $this->removeCache();
    }

    public function dumpAllTranslations(callable $callback = null)
    {
        $this->init();

        foreach ($this->collection as $catalogue => &$localeCollection) {
            foreach ($localeCollection as $locale => &$collection) {
                if (is_callable($callback)) {
                    $callback($catalogue, $locale, $collection['filename']);
                }
                $this->updateLocaleDataTranslations($collection);
            }
        }
    }

    public function init()
    {
        if ($translationFiles = $this->getTranslationsFiles()) {
            $this->collection = $this->getParsedTranslationsFiles($translationFiles);
        }
    }

    private function removeTranslationInternal(string $catalogue, string $locale, string $key)
    {
        if (!$catalogue) {
            throw new \InvalidArgumentException('Catalogue is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$locale) {
            throw new \InvalidArgumentException('Locale is required');
        }

        if (!$this->hasTranslation($catalogue, $locale, $key)) {
            return;
        }

        unset($this->collection[$catalogue][$locale]['entries'][$key]);
        $this->updateLocaleDataTranslations($this->collection[$catalogue][$locale]);

        $event = new PersistenceRemoveEvent($catalogue, $locale, $key);
        $this->eventDispatcher->dispatch($event, PersistenceRemoveEvent::TYPE_POST_REMOVE);
    }

    private function addTranslationInternal(string $catalogue, string $locale, string $key, string $value)
    {
        if (!$catalogue) {
            throw new \InvalidArgumentException('Catalogue is required');
        }

        if (!$key) {
            throw new \InvalidArgumentException('Key is required');
        }

        if (!$locale) {
            throw new \InvalidArgumentException('Locale is required');
        }

        $this->createCatalogueIfNotExist($catalogue, $locale);
        $this->collection[$catalogue][$locale]['entries'][$key] = $value;
        $this->updateLocaleDataTranslations($this->collection[$catalogue][$locale]);

        $event = new PersistencePersistEvent($catalogue, $locale, $key, $value);
        $this->eventDispatcher->dispatch($event, PersistencePersistEvent::TYPE_POST_PERSIST);
    }

    private function createCatalogueIfNotExist(string $catalogue, string $locale): void
    {
        if (!array_key_exists($catalogue, $this->collection)) {
            $this->collection[$catalogue] = [];
        }

        if (!array_key_exists($locale, $this->collection[$catalogue])) {
            $this->collection[$catalogue][$locale] = [
                'entries' => [],
                'filename' => $this->projectDir.'/translations/'.$catalogue.'.'.$locale.'.yml',
                'locale' => $locale,
                'type' => 'yml',
            ];
        }
    }

    private function updateLocaleDataTranslations(array $translationsData)
    {
        if (array_key_exists('filename', $translationsData) &&
            array_key_exists('entries', $translationsData) &&
            count($translationsData['entries'])
        ) {
            $dumper = new Dumper();
            $yamlDumper = $dumper->dump($translationsData['entries'], 1);

            file_put_contents($translationsData['filename'], $yamlDumper);
        }
    }

    private function removeCache()
    {
        $env = $this->cacheDirs;

        foreach ($env as $item) {
            $translationsPath = $this->projectDir.DIRECTORY_SEPARATOR.$item;

            if (file_exists($translationsPath)) {
                $dir = dir($translationsPath);

                while ($file = $dir->read()) {
                    if (in_array($file, ['.', '..', true])) {
                        continue;
                    }
                    unlink($translationsPath.DIRECTORY_SEPARATOR.$file);
                }

                $dir->close();
                rmdir($translationsPath);
            }
        }

        $this->eventDispatcher->dispatch(new CacheRemovedEvent(), CacheRemovedEvent::TYPE_CACHE_REMOVED);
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
            (new Finder())->files()->in($this->srcDir)->exclude('config')->name('*.yml.source')->followLinks()
        );
        $addFiles(
            (new Finder())->files()->in($this->projectDir.'/translations')->name('*.yml.source')->followLinks()
        );

        $translationFileFilter = function (\SplFileInfo $file) {
            return 2 === substr_count($file->getBasename(), '.') && preg_match('/\.\w+$/', $file->getBasename());
        };

        $addFiles(
            (new Finder())->files()->in($this->srcDir)->exclude('config')->name('*.yml')->filter(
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
        $catalogues = [];

        foreach ($files as $filePath) {
            if (!file_get_contents($filePath)) {
                continue;
            }
            [$catalogue, $locale, $type] = explode('.', basename($filePath));

            if ('yml' !== $type) {
                continue;
            }

            $values = $this->yaml->parse(file_get_contents($filePath));

            if (!array_key_exists($catalogue, $catalogues)) {
                $catalogues[$catalogue] = [];
            }

            if (array_key_exists($locale, $catalogues[$catalogue])) {
                $catalogues[$catalogue][$locale]['entries'] = array_merge(
                    $catalogues[$catalogue][$locale]['entries'],
                    $values
                );
                $catalogues[$catalogue][$locale]['filename'] = $this->projectDir.'/translations/'.$catalogue.'.'.$locale.'.yml';
                $catalogues[$catalogue][$locale]['locale'] = $locale;
                $catalogues[$catalogue][$locale]['type'] = $type;
            } else {
                $catalogues[$catalogue][$locale] = [
                    'entries' => $values,
                    'filename' => $this->projectDir.'/translations/'.$catalogue.'.'.$locale.'.yml',
                    'locale' => $locale,
                    'type' => $type,
                ];
            }
        }

        return $catalogues;
    }
}
