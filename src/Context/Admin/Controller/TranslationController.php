<?php

namespace Axioma\TranslationBundle\Context\Admin\Controller;

use Axioma\TranslationBundle\Context\Shared\Config;
use Axioma\TranslationBundle\Context\Shared\Manager\TranslationManagerInterface;
use Axioma\TranslationBundle\Context\Shared\TranslationInterface;
use Knp\Component\Pager\PaginatorInterface;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class TranslationController extends CRUDController
{
    private TranslationManagerInterface $translateManager;
    private TranslatorInterface $translator;
    private PaginatorInterface $paginator;
    private ValidatorInterface $validator;
    private Config $config;

    public function __construct(
        TranslationManagerInterface $translateManager,
        TranslatorInterface $translator,
        PaginatorInterface $paginator,
        ValidatorInterface $validator,
        Config $config
    ) {
        $this->translateManager = $translateManager;
        $this->translator = $translator;
        $this->paginator = $paginator;
        $this->validator = $validator;
        $this->config = $config;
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

        $assert = new Collection([
            'domain' => [
                new Type('string'),
                new NotBlank([
                    'allowNull' => false,
                ]),
                new Length(null, 1, 256),
            ],
            'key' => [
                new Type('string'),
                new NotBlank([
                    'allowNull' => false,
                ]),
                new Length(null, 1, 256),
            ],
            'locales' => [
                new Type('array'),
                new Count(null, 1),
            ],
        ]);

        $data = [
            'domain' => $request->request->get('domain'),
            'key' => $request->request->get('key'),
            'locales' => $request->request->get('locales'),
        ];

        $violations = $this->validator->validate($data, $assert);

        if (0 !== $violations->count()) {
            throw $this->createAccessDeniedException('Something went wrong!');
        }

        $this->translateManager->init();

        foreach ($data['locales'] as $locale => $value) {
            if ($this->translateManager->hasTranslation($data['domain'], $locale, $data['key'])) {
                return new JsonResponse([
                    'isSuccessfuly' => false,
                    'message' => 'The source already exists. Please update it instead.',
                ]);
            }
        }

        $this->translateManager->addTranslations($data['domain'], $data['key'], $data['locales']);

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

        $assert = new Collection([
            'domain' => [
                new Type('string'),
                new NotBlank([
                    'allowNull' => false,
                ]),
                new Length(null, 1, 256),
            ],
            'key' => [
                new Type('string'),
                new NotBlank([
                    'allowNull' => false,
                ]),
                new Length(null, 1, 256),
            ],
            'locale' => [
                new Type('string'),
                new NotBlank([
                    'allowNull' => false,
                ]),
                new Length(null, 1, 256),
            ],
            'value' => [
                new Type('string'),
                new NotNull(),
                new Length(null, 1, 256),
            ],
        ]);

        $data = [
            'domain' => $request->request->get('domain'),
            'key' => $request->request->get('key'),
            'locale' => $request->request->get('locale'),
            'value' => $request->request->get('val'),
        ];

        $violations = $this->validator->validate($data, $assert);

        if (0 !== $violations->count()) {
            throw $this->createAccessDeniedException('Something went wrong!');
        }

        $this->translateManager->init();

        if ($this->translateManager->hasTranslation($data['domain'], $data['locale'], $data['key'])) {
            $oldData = $this
                ->translateManager
                ->getTranslation($data['domain'], $data['key'])
                ->getTranslationValue($data['locale']);

            $this->translateManager->updateTranslation(
                $data['domain'],
                $data['locale'],
                $data['key'],
                $data['value']
            );
        } else {
            $this->translateManager->addTranslation($data['domain'], $data['locale'], $data['key'], $data['value']);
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

        $localesKeys = $this->getLocalesKeys($collection, $default);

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

    /**
     * @param        $collection
     * @param string $default
     * @return array
     */
    private function getLocalesKeys($collection, string $default): array
    {
        $localesKeys = array_map(function (TranslationInterface $translation) {
            return $translation->getLocales();
        }, $collection->toArray());

        $localesKeys = array_merge(...$localesKeys);
        if ($this->config->isFilterLocales() && $this->config->getWhiteListLocales()) {
            $localesKeys = array_merge($localesKeys, $this->config->getWhiteListLocales());
        }
        $localesKeys[] = $default;

        $localesKeys = array_unique($localesKeys);
        usort($localesKeys, function ($a, $b) use ($default) {
            if ($default === $a) {
                return -1;
            }

            if ($default === $b) {
                return 1;
            }

            return strcmp($a, $b);
        });

        return $localesKeys;
    }
}
