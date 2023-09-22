<?php

namespace Axioma\TranslationBundle\Controller;

use Axioma\TranslationBundle\Manager\TranslationManagerInterface;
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

        $catalogue = $request->request->get('catalogue');
        $key = $request->request->get('key');
        $locales = $request->request->get('locales');

        if (!is_array($locales)) {
            throw $this->createAccessDeniedException('Something went wrong!');
        }

        foreach ($locales as $locale => $value) {
            if ($this->translateManager->hasTranslation($catalogue, $locale, $key)) {
                return new JsonResponse([
                    'isSuccessfuly' => false,
                    'message' => 'The source already exists. Please update it instead.',
                ]);
            }
        }

        $this->translateManager->addTranslations($catalogue, $key, $locales);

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

        $catalogue = (string) $request->request->get('catalogue');
        $key = (string) $request->request->get('key');
        $locale = (string) $request->request->get('locale');
        $value = (string) $request->request->get('val');

        if ($catalogue && $key && $locale) {
            $this->translateManager->init();

            if ($this->translateManager->hasTranslation($catalogue, $locale, $key)) {
                $oldData = $this->translateManager->getTranslation($catalogue, $locale, $key);
                $this->translateManager->updateTranslation($catalogue, $locale, $key, $value);
            } else {
                $this->translateManager->addTranslation($catalogue, $locale, $key, $value);
            }
        }

        return new JsonResponse([
            'isSuccessfuly' => true,
            'oldata' => $oldData,
        ]);
    }

    /**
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

        $viewCollection = [];
        $localesKeys = [];

        foreach ($collection as $catalogue => $locales) {
            foreach ($locales as $localeKey => $locale) {
                $localesKeys[$localeKey] = $localeKey;
                foreach ($locale['entries'] ?? [] as $key => $value) {
                    $mergedKey = sprintf('catalogue[%s].key[%s]', $catalogue, $key);

                    $viewCollection[$mergedKey] = $viewCollection[$mergedKey] ?? [
                        'catalogue' => $catalogue,
                        'key' => $key,
                        'locales' => [],
                    ];

                    $viewCollection[$mergedKey]['locales'][$localeKey] = $value;
                }
            }
        }

        $localesKeys = array_keys($localesKeys);

        $searchKey = $request->get('search');

        // Search query
        if ($searchKey) {
            $viewCollection = array_filter($viewCollection, function (array $view) use ($searchKey) {
                if (stripos($view['key'], $searchKey) !== false) {
                    return true;
                }

                if (stripos($view['catalogue'], $searchKey) !== false) {
                    return true;
                }

                foreach ($view['locales'] as $value) {
                    if (stripos($value, $searchKey) !== false) {
                        return true;
                    }
                }

                return false;
            });
        }

        $pagination = [];

        if ($viewCollection) {
            $pagination = $this->paginator->paginate(
                $viewCollection,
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
