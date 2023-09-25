<?php

namespace Axioma\TranslationBundle\Context\Shared;

use Axioma\TranslationBundle\Context\Shared\Event\CacheRemovedEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class CacheService
{
    private EventDispatcherInterface $eventDispatcher;
    private Config $config;
    private string $projectDir;

    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        Config $config,
        string $projectDir
    ) {
        $this->eventDispatcher = $eventDispatcher;
        $this->config = $config;
        $this->projectDir = $projectDir;
    }

    public function clear()
    {
        foreach ($this->config->getCacheDirs() as $item) {
            $translationsPath = implode(DIRECTORY_SEPARATOR, [
                rtrim($this->projectDir, DIRECTORY_SEPARATOR),
                ltrim($item, DIRECTORY_SEPARATOR),
            ]);

            if (file_exists($translationsPath)) {
                $dir = dir($translationsPath);

                while ($file = $dir->read()) {
                    if (in_array($file, ['.', '..', true])) {
                        continue;
                    }
                    $filePath = implode(DIRECTORY_SEPARATOR, [
                        rtrim($translationsPath, DIRECTORY_SEPARATOR),
                        ltrim($file, DIRECTORY_SEPARATOR),
                    ]);
                    unlink($filePath);
                }

                $dir->close();
                rmdir($translationsPath);
            }
        }

        $this->eventDispatcher->dispatch(new CacheRemovedEvent(), CacheRemovedEvent::TYPE_CACHE_REMOVED);
    }
}
