<?php

namespace Axioma\TranslationBundle\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Sonata\AdminBundle\Controller\CoreController;

class TranslationController extends CoreController
{
    /**
     * @param Request $request
     *
     * @return JsonResponse
     * @throws \Exception
     */
    public function addAction(Request $request)
    {
        $response = [
            'isSuccessfuly' => true,
        ];

        if ($request->isXmlHttpRequest()) {
            $translateManager = $this->container->get('axioma.listener.translations');
            $translateManager->onKernelRequest();
            if (null !== $translateManager) {
                $key = $request->request->get('key');
                $locales = $translateManager->getMergedCollection();

                foreach ($locales as $data) {
                    if (isset($data['entries'][$key])) {
                        $response = [
                            'isSuccessfuly' => false,
                            'message'       => 'The source already exists. Please update it instead.',
                        ];
                    } else {
                        $translateManager->addTranslation(
                            $key,
                            $request->request->get('locale')
                        );
                    }
                }

                return new JsonResponse($response);
            }
        }

        throw new \Exception('Something went wrong!');
    }

    /**
     * @param Request $request
     *
     * @return JsonResponse
     * @throws \Exception
     */
    public function updateAction(Request $request)
    {
        if ($request->isXmlHttpRequest()) {
            $translateManager = $this->container->get('axioma.listener.translations');
            $translateManager->onKernelRequest();

            if (null !== $translateManager) {
                $oldData = '';

                $key = (string) $request->request->get('key');
                $locale = (string) $request->request->get('locale');
                $value = (string) $request->request->get('val');

                if (isset($key) && isset($locale) && isset($value)) {
                    $locales = $translateManager->getMergedCollection();

                    if (array_key_exists($locale, $locales) &&
                        array_key_exists('entries', $locales[$locale]) &&
                        is_array($locales[$locale]['entries']) &&
                        array_key_exists($key, $locales[$locale]['entries'])
                    ) {

                        $oldData = $locales[$locale]['entries'][$key];
                    }

                    $translateManager->updateTranslation($key, $locale, $value);
                }

                $response = [
                    'isSuccessfuly' => true,
                    'oldata'        => $oldData,
                ];

                return new JsonResponse($response);
            }
        }

        throw new \Exception('Something went wrong!');
    }

    /**
     * @return JsonResponse
     * @throws \Exception
     */
    public function removeAction()
    {
        // @todo: remove this completely?
//        $request = $this->getRequest();
//
//        if ($request->isXmlHttpRequest()) {
//            $translateManager = $this->container->get('axioma.listener.translations');
//            $translateManager->onKernelRequest();
//
//            if (null !== $translateManager) {
//                $translateManager->removeTranslation((string) $request->request->get('key'));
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
    public function listAction(Request $request)
    {
        $translateManager = $this->container->get('axioma.listener.translations');
        $translateManager->onKernelRequest();

        if (null !== $translateManager) {
            $locales = $translateManager->getMergedCollection();

            $default = $this->container->getParameter('locale', 'en');
            $missing = [];

            // Search query
            if ($searchKey = $request->get('search', null)) {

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
                                if (stripos($locales[$localeKey]['entries'][$key], $searchKey) !== false || stripos($key, $searchKey) !== false) {
                                    $found = true;
                                    break;
                                }
                            }
                            if (!$found) {
                                unset ($locales[$locale]['entries'][$key]);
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
                    if ($locale != $default) {
                        foreach ($locales[$default]['entries'] as $key => $val) {
                            if (!isset($locales[$locale]['entries'][$key])) {
                                $missing[$key] = 1;
                            }
                        }
                    }
                }

                $paginator = $this->get('knp_paginator');

                $pagination = $paginator->paginate(
                    $locales[$default]['entries'],
                    $request->query->get('page', 1),
                    20
                );

                $pagination->setTemplate('AxiomaTranslationBundle:Translation:pagination.html.twig');
            }


            return $this->render(
                'AxiomaTranslationBundle:Translation:list.html.twig',
                [
                    'base_template' => $this->getBaseTemplate(),
                    'admin_pool'    => $this->container->get('sonata.admin.pool'),
                    'blocks'        => $this->container->getParameter('sonata.admin.configuration.dashboard_blocks'),
                    'locales'       => $locales,
                    'default'       => $default,
                    'missing'       => $missing,
                    'empty'         => $empty,
                    'pagination'    => $pagination
                ]
            );
        }

        throw new \Exception('Something went wrong!');
    }
}