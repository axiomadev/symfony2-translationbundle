<?php

namespace Axioma\TranslationBundle\Context\Shared;

class Config
{
    private string $sourceDir;
    private array $cacheDirs;
    private bool $filterLocales;
    private array $whiteListLocales;
    private array $blackListLocales;
    private bool $filterDomains;
    private array $whiteListDomains;
    private array $blackListDomains;

    public function __construct(
        string $sourceDir,
        array $cacheDirs,
        bool $filterLocales,
        array $whiteListLocales,
        array $blackListLocales,
        bool $filterDomains,
        array $whiteListDomains,
        array $blackListDomains
    ) {
        $this->sourceDir = $sourceDir;
        $this->cacheDirs = $cacheDirs;
        $this->filterLocales = $filterLocales;
        $this->whiteListLocales = $whiteListLocales;
        $this->blackListLocales = $blackListLocales;
        $this->filterDomains = $filterDomains;
        $this->whiteListDomains = $whiteListDomains;
        $this->blackListDomains = $blackListDomains;
    }

    public function getSourceDir(): string
    {
        return $this->sourceDir;
    }

    public function getCacheDirs(): array
    {
        return $this->cacheDirs;
    }

    public function isFilterLocales(): bool
    {
        return $this->filterLocales;
    }

    public function getWhiteListLocales(): array
    {
        return $this->whiteListLocales;
    }

    public function getBlackListLocales(): array
    {
        return $this->blackListLocales;
    }

    public function isFilterDomains(): bool
    {
        return $this->filterDomains;
    }

    public function getWhiteListDomains(): array
    {
        return $this->whiteListDomains;
    }

    public function getBlackListDomains(): array
    {
        return $this->blackListDomains;
    }
}
