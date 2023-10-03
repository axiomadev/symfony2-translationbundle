<?php

namespace Axioma\TranslationBundle\Context\Catalogue\Loader;

use Axioma\TranslationBundle\Context\Catalogue\Repository\TranslationEntityRepository;
use Symfony\Component\Translation\Loader\LoaderInterface;
use Symfony\Component\Translation\MessageCatalogue;

/**
 * @todo TODO move logic from listener here
 */
class SourceLoader implements LoaderInterface
{
    private TranslationEntityRepository $translationRepository;

    public function __construct(TranslationEntityRepository $translationRepository)
    {
        $this->translationRepository = $translationRepository;
    }

    public function load($resource, $locale, $domain = 'messages'): MessageCatalogue
    {
        $translations = $this->translationRepository->findBy([
            'locale' => $locale,
            'domain' => $domain,
        ]);

        $catalogue = new MessageCatalogue($locale);

        foreach ($translations as $translation) {
            $catalogue->set($translation->getKey(), $translation->getValue(), $translation->getDomain());
        }

        return $catalogue;
    }
}
