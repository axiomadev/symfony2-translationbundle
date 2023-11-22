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
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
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
            return $this->errorResponse('Something went wrong!');
        }

        $this->translateManager->init();

        foreach ($data['locales'] as $locale => $value) {
            if ($this->translateManager->hasTranslation($data['domain'], $locale, $data['key'])) {
                return $this->errorResponse('The source already exists. Please update it instead.');
            }
        }

        $this->translateManager->addTranslations($data['domain'], $data['key'], $data['locales']);

        return new JsonResponse([]);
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
            return $this->errorResponse('Something went wrong!');
        }

        $this->translateManager->init();

        if ($this->translateManager->hasTranslation($data['domain'], $data['locale'], $data['key'])) {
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
            'data' => $data['value'],
        ]);
    }

    /**
     * @param Request $request
     *
     * @return Response
     * @throws \Exception
     */
    public function listAction(Request $request): Response
    {
        $this->translateManager->init();

        $collection = $this->translateManager->getCollection();

        $default = $request->getLocale() ?? $this->translator->getLocale();

        $localesKeys = $this->getLocalesKeys($collection, $default);

        $assert = new Collection([
            'search' => [
                new Type('string'),
                new Length(null, 1, 256),
            ],
            'page' => [
                new Type('int'),
                new GreaterThanOrEqual(1),
            ],
            'perPage' => [
                new Type('int'),
                new Choice([10, 25, 50, 100, 250]),
            ],
        ]);

        $data = [
            'search' => $request->get('search'),
            'page' => $request->query->getInt('page', 1),
            'perPage' => $request->query->getInt('perPage', 25),
        ];

        $violations = $this->validator->validate($data, $assert);

        if (0 !== $violations->count()) {
            throw new BadRequestHttpException('Something went wrong!');
        }

        $searchKey = $data['search'] ?? null;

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

        $pagination = $this->paginator->paginate(
            $collection->toArray(),
            $data['page'],
            $data['perPage']
        );
        $pagination->setTemplate('@AxiomaTranslation/Translation/pagination.html.twig');

        if ($pagination->getCurrentPageNumber() > $pagination->getPageCount()) {
            return $this->redirectToList();
        }


        return $this->renderWithExtraParams(
            '@AxiomaTranslation/Translation/list.html.twig',
            [
                'layout' => $this->config->getLayout(),
                'action' => 'list',
                'default' => $default,
                'pagination' => $pagination,
                'locales' => $localesKeys,
            ]
        );
    }

    protected function errorResponse(string $message, int $code = Response::HTTP_BAD_REQUEST): Response
    {
        return new JsonResponse([
            'error' => $message,
        ], $code);
    }

    /**
     * @param Request $request
     * @return void
     * @throws \Exception
     */
    protected function checkIsXmlHttpRequest(Request $request): void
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
