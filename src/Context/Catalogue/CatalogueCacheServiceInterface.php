<?php

namespace Axioma\TranslationBundle\Context\Catalogue;

use Axioma\TranslationBundle\Context\Shared\CacheServiceInterface;

interface CatalogueCacheServiceInterface extends CacheServiceInterface
{
    public function clearIfExpired(): void;
    public function isCacheExpired(): bool;
    public function setTimestamp(): void;
}
