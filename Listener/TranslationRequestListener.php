<?php

namespace Axioma\TranslationBundle\Listener;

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

    /**
     * @param string  $rootDir
     * @param  string $srcDir
     */
    public function __construct($rootDir, $srcDir)
    {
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

                    $fileData = [
                        $filePath => [
                            'filename'  => $filePath,
                            'locale'    => $locale,
                            'catalogue' => $catalogue,
                            'type'      => $type,
                            'entries'   => $values,
                        ],
                    ];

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
                        $catalogues[$catalogue][$locale]['data'] = array_merge(
                            $catalogues[$catalogue][$locale]['data'],
                            $fileData
                        );
                    } else {
                        $catalogues[$catalogue][$locale] = [
                            'entries'  => $values,
                            'filename' => $this->rootDir.'/Resources/translations/'.$catalogue.'.'.$locale.'.yml',
                            'locale'   => $locale,
                            'type'     => $type,
                            'data'     => $fileData,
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
     * @param                   $key
     * @param array             $locales
     * @param array|string|null $catalogues
     *
     * @throws DumpException
     * @throws \Exception
     */
    public function addTranslation($key, array $locales, $catalogues = null)
    {
        if ($key && count($locales)) {
            foreach ($locales as $locale => $value) {
                if (!is_array($catalogues)) {
                    $catalogues = $catalogues == null ? array_keys($this->collection) : [$catalogues];
                }

                foreach ($catalogues as $catalogue) {
                    if (!array_key_exists($catalogue, $this->collection)) {
                        $this->collection[$catalogue] = [];
                    }
                    if (!array_key_exists($locale, $this->collection[$catalogue])) {
                        $this->collection[$catalogue][$locale] = [
                            'entries'  => [
                                $key => $value,
                            ],
                            'filename' => $this->rootDir.'/Resources/translations/'.$catalogue.'.'.$locale.'.yml',
                            'locale'   => $locale,
                            'type'     => 'yml',
                            'data'     => [],
                        ];
                    } else {
                        $this->collection[$catalogue][$locale]['entries'][$key] = $value;
                    }

                    $this->updateLocaleDataTranslations($this->collection[$catalogue][$locale]);
                }
            }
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

        foreach ($this->collection as $catalogue => &$localeCollection) {
            if ($catalogue == 'messages') {
                $messages = $localeCollection;
                continue;
            }

            foreach ($localeCollection as $locale => &$collection) {
                if (!array_key_exists($locale, $merged)) {
                    $merged[$locale] = $collection;
                } else {
                    $merged[$locale] = array_merge($merged[$locale], $collection);
                }
            }
        }

        if ($messages !== null) {
            foreach ($messages as $locale => &$collection) {
                if (!array_key_exists($locale, $merged)) {
                    $merged[$locale] = $collection;
                } else {
                    $merged[$locale] = array_merge($merged[$locale], $collection);
                }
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
    public function updateTranslation($key, $locale, $value, $catalogues = null)
    {
        if (isset($key) && isset($locale) && isset($value)) {
            if (!is_array($catalogues)) {
                $catalogues = $catalogues == null ? array_keys($this->collection) : [$catalogues];
            }
            foreach ($catalogues as $catalogue) {
                if (array_key_exists($catalogue, $this->collection) && array_key_exists(
                        $locale,
                        $this->collection[$catalogue]
                    )
                ) {
                    $this->collection[$catalogue][$locale]['entries'][$key] = $value;
                    $this->updateLocaleDataTranslations($this->collection[$catalogue][$locale]);
                }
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