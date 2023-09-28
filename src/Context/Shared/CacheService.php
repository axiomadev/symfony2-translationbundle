<?php

namespace Axioma\TranslationBundle\Context\Shared;

use Axioma\TranslationBundle\Context\Shared\Event\CacheRemovedEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Finder\Finder;

class CacheService
{
    private const CACHE_TIMESTAMP_FILE = 'cache_timestamp';
    private const CATALOGUE_REGEX = '/catalogue\..*\.php$/';

    private EventDispatcherInterface $eventDispatcher;
    private string $cacheDir;

    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        string $cacheDir
    ) {
        $this->eventDispatcher = $eventDispatcher;
        $this->cacheDir = $cacheDir;
    }

    public function clear(?string $locale = null): void
    {
        if (!file_exists($this->cacheDir)) {
            return;
        }

        $finder = $this->findFiles($locale);

        foreach ($finder as $file) {
            $this->removeFileAndMetadata($file->getRealPath());
        }

        $this->updateTimestampFile();

        $this->eventDispatcher->dispatch(new CacheRemovedEvent(), Event\TranslationEvents::CACHE_REMOVED);
    }

    public function clearIfExpired(?\DateTimeInterface $dateTime): void
    {
        if ($dateTime && $this->isCacheExpired($dateTime)) {
            $this->clear();
        }
    }

    protected function isCacheExpired(\DateTimeInterface $dateTime): bool
    {
        $cacheFile = $this->getCacheTimestampFilePath();

        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir);
        }

        if (!file_exists($cacheFile)) {
            touch($cacheFile);

            return true;
        }

        return $dateTime->getTimestamp() > filemtime($cacheFile);
    }

    protected function updateTimestampFile(): void
    {
        $cacheFile = $this->getCacheTimestampFilePath();

        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir);
        }

        if (!file_exists($cacheFile)) {
            touch($cacheFile);
        }

        file_put_contents($cacheFile, time());
    }

    protected function findFiles(?string $locale = null): Finder
    {
        $finder = new Finder();

        $finder->files()->in($this->cacheDir);
        if ($locale) {
            $localeExploded = explode('_', $locale);
            $finder->name(sprintf('/catalogue\.%s.*\.php$/', $localeExploded[0]));
        } else {
            $finder->name(self::CATALOGUE_REGEX);
        }

        return $finder;
    }

    protected function invalidateSystemCacheForFile(string $path): void
    {
        // Invalidate APC Cache
        if (ini_get('apc.enabled') && function_exists('apc_delete_file')) {
            if (apc_exists($path) && !apc_delete_file($path)) {
                throw new \RuntimeException(sprintf('Failed to clear APC Cache for file %s', $path));
            }
        } // Invalidate OPCache
        elseif ((php_sapi_name() === 'cli' ? ini_get('opcache.enable_cli') : ini_get('opcache.enable'))) {
            if (function_exists("opcache_invalidate") && !opcache_invalidate($path, true)) {
                throw new \RuntimeException(sprintf('Failed to clear OPCache for file %s', $path));
            }
        }
    }

    protected function removeFileAndMetadata(string $path): void
    {
        $this->invalidateSystemCacheForFile($path);
        unlink($path);

        $metadata = $path.'.meta';
        if (file_exists($metadata)) {
            $this->invalidateSystemCacheForFile($metadata);
            unlink($metadata);
        }
    }

    protected function getCacheTimestampFilePath(): string
    {
        return $this->cacheDir.'/'.self::CACHE_TIMESTAMP_FILE;
    }
}
