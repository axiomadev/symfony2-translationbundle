<?php

namespace Axioma\TranslationBundle\Manager;

interface TranslationManagerInterface
{
    public function init();
    public function addTranslation($key, array $locales);
    public function getMergedCollection();
    public function updateTranslation($key, $locale, $value);
    public function removeTranslation($key);
    public function dumpAllTranslations($callback = null);
}