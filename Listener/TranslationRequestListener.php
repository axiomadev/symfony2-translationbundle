<?php

namespace Axioma\TranslationBundle\Listener;

use Axioma\TranslationBundle\Event\PersistencePersistEvent;
use Axioma\TranslationBundle\Event\PersistenceRemoveEvent;
use Axioma\TranslationBundle\Event\PersistenceUpdateEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Dumper;
use Symfony\Component\Yaml\Exception\DumpException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Parser;

class TranslationRequestListener
{
    /**
     * @array Locales collection
     */
    public $collection = [];
    /**
     * @var Yaml parser instance
     */
    protected $yaml;
    /**
     * @var string App directory path
     */
    protected $rootDir;
    /**
     * @var string Src directory path
     */
    protected $srcDir;

    /*
     * @var EventDispatcherInterface
     */
    private $eventDispatcher;

    /**
     * @param EventDispatcherInterface $eventDispatcher
     * @param string  $rootDir
     * @param string $srcDir
     */
    public function __construct(EventDispatcherInterface $eventDispatcher, $rootDir, $srcDir)
    {
        $this->eventDispatcher = $eventDispatcher;
        $this->yaml = new Parser();
        $this->rootDir = $rootDir;
        $this->srcDir = $srcDir;
    }

    /**
     * @throws ParseException
     * @throws \Exception
     */
    public function onKernelRequest()
    {
        $this->init();
    }

    /**
     * @throws ParseException
     * @throws \Exception
     */
    private function init()
    {
        $translationFiles = $this->getTranslationsFiles();

        if (is_array($translationFiles) && count($translationFiles)) {
            $this->collection = $this->getParsedTranslationsFiles($translationFiles);
        }
    }

    /**
     * @return array
     */
    private function getTranslationsFiles()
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
            (new Finder())->files()->in($this->rootDir.'/Resources/translations')->name('*.yml.source')->followLinks()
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
            (new Finder())->files()->in($this->rootDir.'/Resources/translations')->name('*.yml')->filter(
                $translationFileFilter
            )->followLinks()
        );

        return $files;
    }

    /**
     * @param array $files
     *
     * @return array
     * @throws ParseException
     * @throws \Exception
     */
    private function getParsedTranslationsFiles(array $files)
    {
        $catalogues = [];

        foreach ($files as $filePath) {
            if (!file_get_contents($filePath)) {
                continue;
            }
            try {
                list($catalogue, $locale, $type) = explode('.', basename($filePath));

                if ($type == 'yml') {
                    $values = $this->yaml->parse(file_get_contents($filePath));

                    if (!array_key_exists($catalogue, $catalogues)) {
                        $catalogues[$catalogue] = [];
                    }

                    if (array_key_exists($locale, $catalogues[$catalogue])) {
                        $catalogues[$catalogue][$locale]['entries'] = array_merge(
                            $catalogues[$catalogue][$locale]['entries'],
                            $values
                        );
                        $catalogues[$catalogue][$locale]['filename'] = $this->rootDir.'/Resources/translations/'.$catalogue.'.'.$locale.'.yml';
                        $catalogues[$catalogue][$locale]['locale'] = $locale;
                        $catalogues[$catalogue][$locale]['type'] = $type;
                    } else {
                        $catalogues[$catalogue][$locale] = [
                            'entries'  => $values,
                            'filename' => $this->rootDir.'/Resources/translations/'.$catalogue.'.'.$locale.'.yml',
                            'locale'   => $locale,
                            'type'     => $type,
                        ];
                    }
                }

            } catch (ParseException $e) {
                throw $e;
            }
        }

        return $catalogues;
    }

    /**
     * @param string $key
     * @param array  $locales [ locale|string => value|string, ... ]
     */
    public function addTranslation($key, array $locales)
    {
        if ($key && count($locales)) {
            foreach ($locales as $locale => $value) {
                if (!array_key_exists('messages', $this->collection)) {
                    $this->collection['messages'] = [];
                }

                if (!array_key_exists($locale, $this->collection['messages'])) {
                    $this->collection['messages'][$locale] = [
                        'entries'  => [],
                        'filename' => $this->rootDir.'/Resources/translations/messages.'.$locale.'.yml',
                        'locale'   => $locale,
                        'type'     => 'yml',
                    ];
                }

                $this->collection['messages'][$locale]['entries'][$key] = $value;
                $this->updateLocaleDataTranslations($this->collection['messages'][$locale]);
            }

            $event = new PersistencePersistEvent($key, $locales);
            $this->eventDispatcher->dispatch(PersistencePersistEvent::TYPE_POST_PERSIST, $event);
        }

        $this->removeCache();
    }

    /**
     * @param array $translationsData
     *
     * @throws DumpException
     * @throws \Exception
     */
    private function updateLocaleDataTranslations(array $translationsData)
    {
        if (array_key_exists('filename', $translationsData) &&
            array_key_exists('entries', $translationsData) &&
            count($translationsData['entries'])
        ) {

            try {
                $dumper = new Dumper();
                $yamlDumper = $dumper->dump($translationsData['entries'], 1);

                file_put_contents($translationsData['filename'], $yamlDumper);
            } catch (DumpException $e) {
                throw $e;
            }
        }
    }

    /**
     * Remove translation files in cache
     */
    private function removeCache()
    {
        $env = ['dev', 'prod'];

        foreach ($env as $item) {

            $translationsPath = $this->rootDir.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.$item.DIRECTORY_SEPARATOR.'translations';

            if (file_exists($translationsPath)) {

                $dir = dir($translationsPath);

                while ($file = $dir->read()) {
                    if ($file == '.' || $file == '..') {
                        continue;
                    }
                    unlink($translationsPath.DIRECTORY_SEPARATOR.$file);
                }

                $dir->close();
                rmdir($translationsPath);
            }
        }
    }

    /**
     * translations by locales from all catalogues, as controller expecting
     *
     * @return array
     */
    public function getMergedCollection()
    {
        $merged = [];
        $messages = null;

        foreach ($this->collection as $catalogue => $localeCollection) {
            foreach ($localeCollection as $locale => $collection) {
                if (!array_key_exists($locale, $merged)) {
                    $merged[$locale] = ['entries' => []];
                }

                $merged[$locale]['entries'] = array_merge($merged[$locale]['entries'], $collection['entries']);
            }
        }

        return $merged;
    }

    /**
     * @param $key
     * @param $locale
     * @param $value
     *
     * @throws DumpException
     * @throws \Exception
     */
    public function updateTranslation($key, $locale, $value)
    {
        if (isset($key) && isset($locale) && isset($value)) {
            foreach ($this->collection as $catalogue => $catalogueLocales) {
                foreach ($catalogueLocales as $siteLocale => $localeData) {
                    foreach ($localeData['entries'] as $entryKey => $entryValue) {
                        if ($entryKey === $key && $siteLocale === $locale) {
                            $this->collection[$catalogue][$locale]['entries'][$key] = $value;
                            $this->updateLocaleDataTranslations($this->collection[$catalogue][$locale]);

                            break 3;
                        }
                    }
                }

                $event = new PersistenceUpdateEvent($key, $locale, $value);
                $this->eventDispatcher->dispatch(PersistenceUpdateEvent::TYPE_POST_UPDATE, $event);
            }
        }

        $this->removeCache();
    }

    /**
     * @param $key
     *
     * @throws DumpException
     * @throws \Exception
     */
    public function removeTranslation($key)
    {
        if (isset($key)) {
            foreach ($this->collection as $catalogue => &$localeCollection) {
                foreach ($localeCollection as $locale => &$collection) {
                    if (array_key_exists($key, $collection['entries'])) {
                        unset($collection['entries'][$key]);
                        $this->updateLocaleDataTranslations($collection);
                    }
                }
            }

            $event = new PersistenceRemoveEvent($key);
            $this->eventDispatcher->dispatch(PersistenceRemoveEvent::TYPE_POST_REMOVE, $event);
        }

        $this->removeCache();
    }

    /**
     * @throws DumpException
     * @throws \Exception
     */
    public function dumpAllTranslations($callback = null)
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
}