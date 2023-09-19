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

    public function addTranslation(string $key, array $locales): void
    {
        if (!$key) {
            return;
        }

        if (!$locales) {
            return;
        }

        foreach ($locales as $locale => $value) {
            $this->createMessagesCatalogueIfNotExist($locale);

            foreach ($this->collection as $catalogue => $data) {
                $this->collection[$catalogue][$locale]['entries'][$key] = $value;
                $this->updateLocaleDataTranslations($this->collection[$catalogue][$locale]);
            }
        }

        $event = new PersistencePersistEvent($key, $locales);
        $this->eventDispatcher->dispatch($event, PersistencePersistEvent::TYPE_POST_PERSIST);

        $this->removeCache();
    }

    public function getMergedCollection(): array
    {
        $merged = [];

        foreach ($this->collection as $localeCollection) {
            foreach ($localeCollection as $locale => $collection) {
                if (!array_key_exists($locale, $merged)) {
                    $merged[$locale] = ['entries' => []];
                }

                $merged[$locale]['entries'] = array_merge($merged[$locale]['entries'], $collection['entries']);
            }
        }

        return $merged;
    }

    public function updateTranslation(string $key, string $locale, string $value)
    {
        if (!$key || !$locale) {
            return;
        }

        foreach ($this->collection as $catalogue => $catalogueLocales) {
            foreach ($catalogueLocales as $siteLocale => $localeData) {
                foreach ($localeData['entries'] as $entryKey => $entryValue) {
                    if ($entryKey === $key && $siteLocale === $locale) {
                        $this->collection[$catalogue][$locale]['entries'][$key] = $value;
                        $this->updateLocaleDataTranslations($this->collection[$catalogue][$locale]);
                    }
                }
            }

        }
        $event = new PersistenceUpdateEvent($key, $locale, $value);
        $this->eventDispatcher->dispatch($event, PersistenceUpdateEvent::TYPE_POST_UPDATE);

        $this->removeCache();
    }

    public function removeTranslation(string $key)
    {
        if (!$key) {
            return;
        }

        foreach ($this->collection as &$localeCollection) {
            foreach ($localeCollection as &$collection) {
                if (array_key_exists($key, $collection['entries'])) {
                    unset($collection['entries'][$key]);
                    $this->updateLocaleDataTranslations($collection);
                }
            }
        }

        $event = new PersistenceRemoveEvent($key);
        $this->eventDispatcher->dispatch($event, PersistenceRemoveEvent::TYPE_POST_REMOVE);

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

    /**
     * @param $locale
     * @return void
     */
    private function createMessagesCatalogueIfNotExist($locale): void
    {
        if (!array_key_exists('messages', $this->collection)) {
            $this->collection['messages'] = [];
        }

        if (!array_key_exists($locale, $this->collection['messages'])) {
            $this->collection['messages'][$locale] = [
                'entries' => [],
                'filename' => $this->projectDir.'/translations/messages.'.$locale.'.yml',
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
