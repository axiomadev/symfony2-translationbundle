<?php

namespace Axioma\TranslationBundle\Context\Catalogue\Loader;

use Symfony\Component\Translation\Loader\LoaderInterface;
use Symfony\Component\Translation\MessageCatalogue;

/**
 * @todo TODO move logic from listener here
 */
class SourceLoader implements LoaderInterface
{
    public function load($resource, $locale, $domain = 'messages'): MessageCatalogue
    {
        return new MessageCatalogue($locale);
    }
}
