<?php

namespace Axioma\TranslationBundle\Context\Catalogue\EventSubscriber;

use Axioma\TranslationBundle\Context\Catalogue\CatalogueCacheServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class CleanTranslationCacheListener implements EventSubscriberInterface
{
    private CatalogueCacheServiceInterface $cacheService;

    public function __construct(CatalogueCacheServiceInterface $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'kernel.request' => 'onKernelRequest',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->cacheService->clearIfExpired();
        }
    }
}
