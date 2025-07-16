<?php

namespace Axioma\TranslationBundle\Context\Shared\Event\EventSubscriber;

use Axioma\TranslationBundle\Context\Shared\CacheServiceInterface;
use Axioma\TranslationBundle\Context\Shared\Event\PersistencePersistEvent;
use Axioma\TranslationBundle\Context\Shared\Event\PersistenceRemoveEvent;
use Axioma\TranslationBundle\Context\Shared\Event\PersistenceUpdateEvent;
use Axioma\TranslationBundle\Context\Shared\Event\TranslationEvents;
use Axioma\TranslationBundle\Context\Shared\Manager\TranslationManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class CacheClearEventsSubscriber implements EventSubscriberInterface
{
    private CacheServiceInterface $cacheService;
    private TranslationManagerInterface $manager;

    public function __construct(CacheServiceInterface $cacheService, TranslationManagerInterface $manager)
    {
        $this->cacheService = $cacheService;
        $this->manager = $manager;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            TranslationEvents::POST_REMOVE => 'postRemove',
            TranslationEvents::POST_PERSIST => 'postPersist',
            TranslationEvents::POST_UPDATE => 'postUpdate',
            TranslationEvents::CACHE_REMOVED => 'cacheRemoved',
        ];
    }

    public function cacheRemoved(): void
    {
        $this->manager->init();
    }

    public function postRemove(PersistenceRemoveEvent $event): void
    {
        $this->cacheService->clear($event->getLocale());
    }

    public function postPersist(PersistencePersistEvent $event): void
    {
        $this->cacheService->clear($event->getLocale());
    }

    public function postUpdate(PersistenceUpdateEvent $event): void
    {
        $this->cacheService->clear($event->getLocale());
    }
}
