<?php

namespace Axioma\TranslationBundle\Context\Shared;

interface CacheServiceInterface
{
    public function clear(?string $locale = null): void;
}
