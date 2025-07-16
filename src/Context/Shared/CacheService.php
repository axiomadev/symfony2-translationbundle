<?php

namespace Axioma\TranslationBundle\Context\Shared;

use Axioma\TranslationBundle\Context\Shared\Event\CacheRemovedEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Finder\Finder;

class CacheService implements CacheServiceInterface
{
    private const string CATALOGUE_REGEX = '/catalogue\..*\.php$/';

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

        $this->eventDispatcher->dispatch(new CacheRemovedEvent(), Event\TranslationEvents::CACHE_REMOVED);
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
        if (ini_get('apc.enabled') && function_exists('apc_delete_file')) {
            // Invalidate APC Cache
            if (apc_exists($path) && !apc_delete_file($path)) {
                throw new \RuntimeException(sprintf('Failed to clear APC Cache for file %s', $path));
            }
        } elseif ((php_sapi_name() === 'cli' ? ini_get('opcache.enable_cli') : ini_get('opcache.enable'))) {
            // Invalidate OPCache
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
}
