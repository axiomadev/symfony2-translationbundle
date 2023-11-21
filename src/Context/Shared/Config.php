<?php

namespace Axioma\TranslationBundle\Context\Shared;

class Config
{
    private bool $filterLocales;
    private array $whiteListLocales;
    private array $blackListLocales;
    private bool $filterDomains;
    private array $whiteListDomains;
    private array $blackListDomains;
    private string $layout;

    public function __construct(
        bool $filterLocales,
        array $whiteListLocales,
        array $blackListLocales,
        bool $filterDomains,
        array $whiteListDomains,
        array $blackListDomains,
        string $layout
    ) {
        $this->filterLocales = $filterLocales;
        $this->whiteListLocales = $whiteListLocales;
        $this->blackListLocales = $blackListLocales;
        $this->filterDomains = $filterDomains;
        $this->whiteListDomains = $whiteListDomains;
        $this->blackListDomains = $blackListDomains;
        $this->layout = $layout;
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

    public function getLayout(): string
    {
        return $this->layout;
    }
}
