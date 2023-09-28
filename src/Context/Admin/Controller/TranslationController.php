<?php

namespace Axioma\TranslationBundle\Context\Admin\Controller;

use Axioma\TranslationBundle\Context\Shared\Manager\TranslationManagerInterface;
use Axioma\TranslationBundle\Context\Shared\TranslationInterface;
use Knp\Component\Pager\PaginatorInterface;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

class TranslationController extends CRUDController
{
    private TranslationManagerInterface $translateManager;
    private TranslatorInterface $translator;
    private PaginatorInterface $paginator;

    public function __construct(
        TranslationManagerInterface $translateManager,
        TranslatorInterface $translator,
        PaginatorInterface $paginator
    ) {
        $this->translateManager = $translateManager;
        $this->translator = $translator;
        $this->paginator = $paginator;
    }

    /**
     * @param Request $request
     *
     * @return JsonResponse
     * @throws \Exception
     */
    public function addAction(Request $request): Response
    {
        $this->checkIsXmlHttpRequest($request);

        $this->translateManager->init();

        $domain = $request->request->get('domain');
        $key = $request->request->get('key');
        $locales = $request->request->get('locales');

        if (!is_array($locales)) {
            throw $this->createAccessDeniedException('Something went wrong!');
        }

        foreach ($locales as $locale => $value) {
            if ($this->translateManager->hasTranslation($domain, $locale, $key)) {
                return new JsonResponse([
                    'isSuccessfuly' => false,
                    'message' => 'The source already exists. Please update it instead.',
                ]);
            }
        }

        $this->translateManager->addTranslations($domain, $key, $locales);

        return new JsonResponse([
            'isSuccessfuly' => true,
        ]);
    }

    /**
     * @param Request $request
     *
     * @return JsonResponse
     * @throws \Exception
     */
    public function updateAction(Request $request): Response
    {
        $this->checkIsXmlHttpRequest($request);

        $oldData = '';

        $domain = (string) $request->request->get('domain');
        $key = (string) $request->request->get('key');
        $locale = (string) $request->request->get('locale');
        $value = (string) $request->request->get('val');

        if ($domain && $key && $locale) {
            $this->translateManager->init();

            if ($this->translateManager->hasTranslation($domain, $locale, $key)) {
                $oldData = $this->translateManager->getTranslation($domain, $key)->getTranslationValue($locale);
                $this->translateManager->updateTranslation($domain, $locale, $key, $value);
            } else {
                $this->translateManager->addTranslation($domain, $locale, $key, $value);
            }
        }

        return new JsonResponse([
            'isSuccessfuly' => true,
            'oldata' => $oldData,
        ]);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     * @throws \Exception
     */
    public function removeAction(Request $request): Response
    {
        // @todo: remove this completely?
//        $request = $this->getRequest();
//
//        if ($request->isXmlHttpRequest()) {
//            $this->translateManager = $this->container->get('axioma.listener.translations');
//            $this->translateManager->onKernelRequest();
//
//            if (null !== $this->translateManager) {
//                $this->translateManager->removeTranslation((string) $request->request->get('key'));
//
//                $response = [
//                    'isSuccessfuly' => true,
//                ];
//
//                return new JsonResponse($response);
//            }
//        }

        throw new \Exception('Something went wrong!');
    }

    /**
     * @param Request $request
     *
     * @return mixed
     * @throws \Exception
     */
    public function listAction(Request $request): Response
    {
        $this->translateManager->init();

        $collection = $this->translateManager->getCollection();

        $default = $request->getLocale() ?? $this->translator->getLocale();

        $localesKeys = array_map(function (TranslationInterface $translation) {
            return $translation->getLocales();
        }, $collection->toArray());
        $localesKeys = array_merge(...$localesKeys);
        $localesKeys = array_unique($localesKeys);

        $searchKey = $request->get('search');

        // Search query
        if ($searchKey) {
            $collection = $collection->filter(function (TranslationInterface $translation) use ($searchKey) {
                if (stripos($translation->getKey(), $searchKey) !== false) {
                    return true;
                }

                if (stripos($translation->getDomain(), $searchKey) !== false) {
                    return true;
                }

                foreach ($translation->getTranslations() as $localeTranslation) {
                    if (stripos($localeTranslation->getValue(), $searchKey) !== false) {
                        return true;
                    }
                }

                return false;
            });
        }

        $pagination = [];

        if ($collection) {
            $pagination = $this->paginator->paginate(
                $collection->toArray(),
                $request->query->get('page', 1),
                20
            );

            $pagination->setTemplate('@AxiomaTranslation/Translation/pagination.html.twig');
        }

        return $this->renderWithExtraParams(
            '@AxiomaTranslation/Translation/list.html.twig',
            [
                'action' => 'list',
                'default' => $default,
                'pagination' => $pagination,
                'locales' => $localesKeys,
            ]
        );
    }

    /**
     * @param Request $request
     * @return void
     * @throws \Exception
     */
    public function checkIsXmlHttpRequest(Request $request): void
    {
        if (!$request->isXmlHttpRequest()) {
            throw $this->createAccessDeniedException('Something went wrong!');
        }
    }
}
