<?php

namespace Axioma\TranslationBundle\Context\Catalogue;

use Axioma\TranslationBundle\Context\Catalogue\Repository\TranslationEntityRepository;
use Axioma\TranslationBundle\Context\Shared\CacheService;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class CatalogueCacheService extends CacheService implements CatalogueCacheServiceInterface
{
    protected CacheItemPoolInterface $timestampCachePool;
    private TranslationEntityRepository $repository;

    public function __construct(
        EventDispatcherInterface $eventDispatcher,
        string $cacheDir,
        TranslationEntityRepository $repository,
        CacheItemPoolInterface $timestampCachePool
    ) {
        parent::__construct($eventDispatcher, $cacheDir);
        $this->repository = $repository;
        $this->timestampCachePool = $timestampCachePool;
    }

    public function clear(?string $locale = null): void
    {
        $this->clearTimestamp();
        parent::clear($locale);
    }

    public function clearIfExpired(): void
    {
        $dateTime = $this->repository->getLastUpdated();

        if ($dateTime && $this->isCacheExpired()) {
            $this->clear();
        }
    }

    public function setTimestamp(): void
    {
        $timestampItem = $this->getTimestampItem();
        $timestampItem->set(time());

        $this->timestampCachePool->save($timestampItem);
    }

    public function isCacheExpired(): bool
    {
        if (!$timestamp = $this->getTimestamp()) {
            return true;
        }

        $dateTime = $this->repository->getLastUpdated();

        return $dateTime && $dateTime->getTimestamp() > $timestamp;
    }

    private function getTimestampItem(): CacheItemInterface
    {
        return $this->timestampCachePool->getItem('cache_timestamp');
    }

    private function getTimestamp(): ?int
    {
        $timestamp = $this->getTimestampItem()->get();

        return is_int($timestamp) ? $timestamp : null;
    }

    private function clearTimestamp(): void
    {
        $this->timestampCachePool->deleteItem('cache_timestamp');
    }
}
