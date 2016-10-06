<?php

namespace Axioma\TranslationBundle\Listener;

use Symfony\Component\HttpKernel\Event\GetResponseEvent;
use Symfony\Component\HttpKernel\HttpKernel;

use Symfony\Component\Finder\Finder;

use Symfony\Component\Yaml\Parser;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Dumper;
use Symfony\Component\Yaml\Exception\DumpException;

class TranslationRequestListener
{
    /**
     * @var Yaml parser instance
     */
    protected $yaml;

    /**
     * @var Finder instance
     */
    protected $finder;

    /**
     * @var string App directory path
     */
    protected $rootDir;

    /**
     * @var string Src directory path
     */
    protected $srcDir;

    /**
     * @array Locales collection
     */
    public $collection = [];

    /**
     * @param string $rootDir
     */
    public function __construct($rootDir)
    {
        $this->yaml = new Parser();
        $this->finder = new Finder();
        $this->rootDir = $rootDir;
        $this->srcDir = $this->rootDir . '/../src';
    }

    /**
     * @throws ParseException
     * @throws \Exception
     */
    public function onKernelRequest()
    {
        $translationFiles = $this->getTranslationsFiles();

        if (is_array($translationFiles) && count($translationFiles)) {
            $this->collection = $this->getParsedTranslationsFiles($translationFiles);
        }
    }

    /**
     * @param       $key
     * @param array $locales
     *
     * @throws DumpException
     * @throws \Exception
     */
    public function addTranslation($key, array $locales)
    {
        if ($key && count($locales)) {
            foreach ($locales as $locale => $value) {
                if (array_key_exists($locale, $this->collection)) {
                    $this->collection[$locale]['entries'][$key] = $value;
                    $this->updateLocaleDataTranslations($this->collection[$locale]);

                    /*if (count($this->collection[$locale]['data']) > 1) {
                        $localesFilePath = array_keys($this->collection[$locale]['data']);

                        $filePath = '';
                        foreach ($localesFilePath as $localeFilePath) {
                            $filePath = $localeFilePath;

                            if (preg_match('/messages/', $localeFilePath)) {
                                break;
                            }
                        }

                        $this->collection[$locale]['data'][$filePath]['entries'][$key] = $value;

                        $this->updateLocaleDataTranslations($this->collection[$locale]['data'][$filePath]);
                    } else {
                        foreach ($this->collection[$locale]['data'] as $filePath => $data) {
                            $this->collection[$locale]['data'][$filePath]['entries'][$key] = $value;

                            $this->updateLocaleDataTranslations($this->collection[$locale]['data'][$filePath]);
                        }
                    }*/
                }
            }
        }

        $this->removeCache();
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
            if (array_key_exists($locale, $this->collection)) {
                $this->collection[$locale]['entries'][$key] = $value;
                $this->updateLocaleDataTranslations($this->collection[$locale]);

                /*foreach ($this->collection[$locale]['data'] as $filePath => $data) {
                    $this->collection[$locale]['data'][$filePath]['entries'][$key] = $value;

                    $this->updateLocaleDataTranslations($this->collection[$locale]['data'][$filePath]);
                }*/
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
            foreach ($this->collection as $locale => $collection) {
                if (array_key_exists($key, $this->collection[$locale]['entries'])) {

                    unset($this->collection[$locale]['entries'][$key]);
                    $this->updateLocaleDataTranslations($this->collection[$locale]);

                    /*foreach ($collection['data'] as $filePath => $data) {
                        if (array_key_exists($key, $data['entries'])) {

                            unset(
                                $data['entries'][$key],
                                $this->collection[$locale]['data'][$filePath]['entries'][$key]
                            );

                            $this->updateLocaleDataTranslations($data);
                        }
                    }*/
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
     * @param array $files
     *
     * @return array
     * @throws ParseException
     * @throws \Exception
     */
    private function getParsedTranslationsFiles(array $files)
    {
        $locales = [];

        foreach ($files as $filePath) {
            if (!file_get_contents($filePath)) {
                continue;
            }
            try {
                list($name, $locale, $type) = explode('.', basename($filePath));

                if ($type == 'yml') {
                    $values = $this->yaml->parse(file_get_contents($filePath));

                    $fileData = [
                        $filePath => [
                            'filename' => $filePath,
                            'locale'   => $locale,
                            'type'     => $type,
                            'entries'  => $values
                        ]
                    ];

                    if (array_key_exists($locale, $locales)) {
                        $locales[$locale]['entries'] = array_merge($values, $locales[$locale]['entries']);
                        $locales[$locale]['filename'] = $this->rootDir.'/Resources/translations/messages.'.$locale.'.yml';
                        $locales[$locale]['locale'] = $locale;
                        $locales[$locale]['type'] = $type;
                        $locales[$locale]['data'] = array_merge($fileData, $locales[$locale]['data']);
                    } else {
                        $locales[$locale] = [
                            'entries' => $values,
                            'data'    => $fileData,
                        ];
                    }
                }

            } catch (ParseException $e) {
                throw $e;
            }
        }

        dump($locales);
        return $locales;
    }

    /**
     * @return array
     */
    private function getTranslationsFiles()
    {
        $this->finder->files()->in($this->srcDir)->exclude('config')->name('*.yml')->name('*.yml.source')->followLinks();
        $this->finder->sortByName();

        $files = [];

        if (iterator_count($this->finder)) {
            foreach ($this->finder as $file) {
                $files[] = $file->getRealpath();
            }
        }

        $this->finder->files()->in($this->rootDir . '/Resources/translations')->name('*.yml')->name('*.yml.source')->followLinks();
        $this->finder->sortByName();

        if (iterator_count($this->finder)) {
            foreach ($this->finder as $file) {
                $files[] = $file->getRealpath();
            }
        }

        return $files;
    }

    /**
     * Remove translation files in cache
     */
    private function removeCache()
    {
        $env = ['dev', 'prod'];

        foreach ($env as $item) {

            $translationsPath = $this->rootDir . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . $item . DIRECTORY_SEPARATOR . 'translations';

            if (file_exists($translationsPath)) {

                $dir = dir($translationsPath);

                while ($file = $dir->read()) {
                    if ($file == '.' || $file == '..') {
                        continue;
                    }
                    unlink($translationsPath . DIRECTORY_SEPARATOR . $file);
                }

                $dir->close();
                rmdir($translationsPath);
            }
        }
    }
}