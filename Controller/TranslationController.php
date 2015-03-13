<?php

namespace Axioma\TranslationBundle\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Sonata\AdminBundle\Controller\CoreController;

class TranslationController extends CoreController
{

    public function addAction()
    {
        $request = $this->getRequest();
        $response = array(
            'isSuccessfuly' => true,
        );

        if ($request->isXmlHttpRequest()) {
            $translateManager = $this->container->get('axioma.listener.translation');
            $translateManager->onKernelRequest();
            if (null !== $translateManager) {
                $key = $request->request->get('key');
                $locales = $translateManager->collection;

                foreach ($locales as $data) {
                    if (isset($data['entries'][$key])) {
                        $response = array(
                            'isSuccessfuly' => false,
                            'message' => 'The source already exists. Please update it instead.',
                        );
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

    public function updateAction()
    {
        $request = $this->getRequest();

        if ($request->isXmlHttpRequest()) {
            $translateManager = $this->container->get('axioma.listener.translation');
            $translateManager->onKernelRequest();

            if (null !== $translateManager) {
                $oldData = '';

                $key = (string)$request->request->get('key');
                $locale = (string)$request->request->get('locale');
                $value = (string)$request->request->get('val');

                if (isset($key) && isset($locale) && isset($value)) {
                    if (array_key_exists($locale, $translateManager->collection) &&
                        array_key_exists('entries', $translateManager->collection[$locale]) &&
                        array_key_exists($key, $translateManager->collection[$locale]['entries'])
                    ) {

                        $oldData = $translateManager->collection[$locale]['entries'][$key];
                    }

                    $translateManager->updateTranslation($key, $locale, $value);
                }

                $response = array(
                    'isSuccessfuly' => true,
                    'oldata' => $oldData,
                );

                return new JsonResponse($response);
            }
        }

        throw new \Exception('Something went wrong!');
    }

    public function removeAction()
    {
        $request = $this->getRequest();

        if ($request->isXmlHttpRequest()) {
            $translateManager = $this->container->get('axioma.listener.translation');
            $translateManager->onKernelRequest();

            if (null !== $translateManager) {
                $translateManager->removeTranslation((string)$request->request->get('key'));

                $response = array(
                    'isSuccessfuly' => true,
                );

                return new JsonResponse($response);
            }
        }

        throw new \Exception('Something went wrong!');
    }

    public function listAction()
    {
        $translateManager = $this->container->get('axioma.listener.translation');
        $translateManager->onKernelRequest();
        
        if (null !== $translateManager) {
            $locales = $translateManager->collection;

            $data = array();
            $default = $this->container->getParameter('locale', 'en');
            $missing = array();

            foreach ($data as $d) {
                if (!isset($locales[$d['locale']])) {
                    $locales[$d['locale']] = array(
                        'entries' => array(),
                        'data' => array()
                    );
                }
                if (is_array($d['entries'])) {
                    $locales[$d['locale']]['entries'] = array_merge($locales[$d['locale']]['entries'], $d['entries']);
                    $locales[$d['locale']]['data'][$d['filename']] = $d;
                }
            }
            
            $keys = array_keys($locales);

            // Search query
            if ($searchKey = $this->get('request')->get('search', null)) {
                $foundResults = [];

                foreach ($locales as $locale => $localeInfo) {
                    if (isset($localeInfo['entries'])) {
                        // Iteration entries in locale
                        foreach ($localeInfo['entries'] as $key => $value) {
                            if (
                                stripos(mb_strtolower($key, 'UTF-8'), mb_strtolower($searchKey, 'UTF-8')) !== false
                                || stripos(mb_strtolower($value, 'UTF-8'), mb_strtolower($searchKey, 'UTF-8')) !== false
                            ) {
                                if (!array_key_exists($locale, $foundResults)) {
                                    // Dirty, but we need to order found result locales in the correct order.
                                    foreach ($keys as $uniqueLocaleCode) {
                                        $foundResults[$uniqueLocaleCode]['entries'] = [];
                                    }
                                }

                                if (!array_key_exists($key, $foundResults[$locale]['entries'])) {
                                    $foundResults[$locale]['entries'][$key] = $value;

                                    // And now just adding all other keys.
                                    foreach ($keys as $uniqueLocaleCode) {
                                        if ($uniqueLocaleCode != $locale) {
                                            $otherValue = '';

                                            if (
                                                array_key_exists($uniqueLocaleCode, $locales)
                                                && array_key_exists('entries', $locales[$uniqueLocaleCode])
                                                && array_key_exists($key, $locales[$uniqueLocaleCode]['entries'])
                                            ) {
                                                $otherValue = $locales[$uniqueLocaleCode]['entries'][$key];
                                            }

                                            $foundResults[$uniqueLocaleCode]['entries'][$key] = $otherValue;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                $locales = $foundResults;
            }

            $empty = empty($locales[$default]['entries']);
            $pagination = array();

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
                    $this->get('request')->query->get('page', 1),
                    ($this->container->hasParameter('axioma.translation.admin.per_page') ?
                        $this->container->getParameter('axioma.translation.admin.per_page'): 20)
                );

                $pagination->setTemplate('TranslationBundle:Translation:pagination.html.twig');
            }


            return $this->render(
                'TranslationBundle:Translation:list.html.twig',
                array(
                    'base_template' => $this->getBaseTemplate(),
                    'admin_pool' => $this->container->get('sonata.admin.pool'),
                    'blocks' => $this->container->getParameter('sonata.admin.configuration.dashboard_blocks'),
                    'locales' => $locales,
                    'default' => $default,
                    'missing' => $missing,
                    'empty' => $empty,
                    'pagination' => $pagination
                )
            );
        }

        throw new \Exception('Something went wrong!');
    }
}
