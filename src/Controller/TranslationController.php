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
        $response = [
            'isSuccessfuly' => true,
        ];

        $this->checkIsXmlHttpRequest($request);

        $this->translateManager->init();

        $key = $request->request->get('key');
        $locales = $this->translateManager->getMergedCollection();

        foreach ($locales as $data) {
            if (isset($data['entries'][$key])) {
                $response = [
                    'isSuccessfuly' => false,
                    'message' => 'The source already exists. Please update it instead.',
                ];
            } else {
                $this->translateManager->addTranslation(
                    $key,
                    $request->request->get('locale')
                );
            }
        }

        return new JsonResponse($response);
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

        $key = (string) $request->request->get('key');
        $locale = (string) $request->request->get('locale');
        $value = (string) $request->request->get('val');

        if ($key && $locale) {
            $this->translateManager->init();
            $locales = $this->translateManager->getMergedCollection();

            if (array_key_exists($locale, $locales) &&
                array_key_exists('entries', $locales[$locale]) &&
                is_array($locales[$locale]['entries']) &&
                array_key_exists($key, $locales[$locale]['entries'])
            ) {
                $oldData = $locales[$locale]['entries'][$key];
            }

            $this->translateManager->updateTranslation($key, $locale, $value);
        }

        $response = [
            'isSuccessfuly' => true,
            'oldata' => $oldData,
        ];

        return new JsonResponse($response);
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

        $locales = $this->translateManager->getMergedCollection();

        $default = $request->getLocale() ?? $this->translator->getLocale();
        $missing = [];

        $searchKey = $request->get('search');

        // Search query
        if ($searchKey) {
            $localeKeys = [];
            foreach ($locales as $locale => $localeInfo) {
                $localeKeys[] = $locale;
            }

            foreach ($locales as $locale => $localeInfo) {
                if (isset($localeInfo['entries'])) {
                    // Iteration entries in locale
                    foreach ($localeInfo['entries'] as $key => $value) {
                        $found = false;
                        foreach ($localeKeys as $localeKey) {
                            if (stripos($locales[$localeKey]['entries'][$key], $searchKey) !== false ||
                                stripos($key, $searchKey) !== false
                            ) {
                                $found = true;
                                break;
                            }
                        }
                        if (!$found) {
                            unset($locales[$locale]['entries'][$key]);
                        }
                    }
                }
                break;
            }
        }

        $keys = array_keys($locales);
        $empty = empty($locales[$default]['entries']);
        $pagination = [];

        if (!$empty) {
            foreach ($keys as $locale) {
                if ($locale !== $default) {
                    foreach ($locales[$default]['entries'] as $key => $val) {
                        if (!isset($locales[$locale]['entries'][$key])) {
                            $missing[$key] = 1;
                        }
                    }
                }
            }

            $pagination = $this->paginator->paginate(
                $locales[$default]['entries'],
                $request->query->get('page', 1),
                20
            );

            $pagination->setTemplate('@AxiomaTranslation/Translation/pagination.html.twig');
        }

        return $this->renderWithExtraParams(
            '@AxiomaTranslation/Translation/list.html.twig',
            [
                'action' => 'list',
                'locales' => $locales,
                'default' => $default,
                'missing' => $missing,
                'empty' => $empty,
                'pagination' => $pagination,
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
