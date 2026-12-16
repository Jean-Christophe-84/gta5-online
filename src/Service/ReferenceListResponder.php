<?php

declare(strict_types=1);

namespace App\Service;

use App\Helper\AbstractReferenceHelper;
use App\Helper\ConfigurationHelper;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\String\Inflector\EnglishInflector;
use Symfony\Component\String\UnicodeString;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

readonly class ReferenceListResponder
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private DeletionResponder $deletionResponder, private ErrorResponder $errorResponder,
        private RequestStack        $requestStack, private Security $security, private Environment $twig
    ) {
    }

    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    public function delete(AbstractReferenceHelper $helper, string $permission, Request $request): JsonResponse
    {
        if (!$this->security->isGranted($permission)) {
            return $this->forbidden();
        }

        $id = (int)$request->request->get($this->getCamelName($helper) . 'Id');

        if (!$row = $helper->getOne($id)) {
            return $this->failure('a_technical_error_occurred');
        }

        if (!empty($helper->getDeletion($id)['blockers'])) {
            return $this->failure('deletion_impossible');
        }

        try {
            $helper->delete($id);

            return $this->saved($helper, 'success_' . $helper->getName() . '_delete', ['name' => $row['name']]);
        } catch (Exception $exception) {
            return $this->errorResponder->json(
                $exception, ucfirst($this->configurationHelper->getTranslateLocale('error_' . $helper->getName() . '_delete', ['name' => $row['name']]))
            );
        }
    }

    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    public function filter(AbstractReferenceHelper $helper, string $permission, Request $request): JsonResponse
    {
        if (!$this->security->isGranted($permission)) {
            return $this->forbidden();
        }

        $filter = [];

        foreach ($helper->getFilterFields() as $key => $default) {
            $filter[$key] = is_array($default) ? $request->query->all($key) : (string)$request->query->get($key);
        }

        $filter = [...$filter, 'search' => (string)$request->query->get('search'), 'page' => max(1, (int)$request->query->get('page'))];

        if (!$request->query->get('orderNew')) {
            $filter['order'] = $helper->getFilter()['order'];
        }

        foreach ($request->query->all('orders') as $key => $order) {
            $filter['order'][$key] = strtoupper($order);
        }

        $this->requestStack->getSession()->set($this->getCamelName($helper), $filter);

        return $this->getListResponse($helper, ['success' => true]);
    }

    public function forbidden(): JsonResponse
    {
        return $this->failure('you_are_not_allowed_to_access_this_page');
    }

    /**
     * @param array{add: string, delete: string, edit: string} $permissions
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    public function get(AbstractReferenceHelper $helper, array $permissions, Request $request): JsonResponse
    {
        $delete = $request->query->getBoolean('delete');
        $id     = (int)$request->query->get($this->getCamelName($helper) . 'Id');

        if ($id ? !$this->security->isGranted($delete ? $permissions['delete'] : $permissions['edit'])
            : $delete || !$this->security->isGranted($permissions['add'])
        ) {
            return $this->forbidden();
        }

        $row      = $id ? $helper->getOne($id) : null;
        $template = $this->render(
            $helper, '_partial/body.html.twig', [...$helper->getBodyParameters($row), $this->getCamelName($helper) => $row]
        );

        if ($delete) {
            return $this->deletionResponder->json($template, $helper->getDeletion($id));
        }

        return new JsonResponse(['success' => true, 'template' => $template]);
    }

    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    public function index(AbstractReferenceHelper $helper, string $permission): Response
    {
        if (!$this->security->isGranted($permission)) {
            throw new AccessDeniedHttpException(ucfirst($this->configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')));
        }

        $filter = $helper->getFilter();

        return new Response(
            $this->render(
                $helper,
                'index.html.twig',
                [
                    ...$helper->getFilterParameters($filter),
                    'filter'                      => $filter,
                    $this->getPluralName($helper) => $helper->getList($filter),
                    'totalNames'                  => $helper->getTotalNames()
                ]
            )
        );
    }

    /**
     * @param array<int|string, mixed> $parameters
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    public function saved(AbstractReferenceHelper $helper, string $message, array $parameters): JsonResponse
    {
        return $this->getListResponse(
            $helper, ['message' => ucfirst($this->configurationHelper->getTranslateLocale($message, $parameters)), 'success' => true]
        );
    }

    private function failure(string $message): JsonResponse
    {
        return new JsonResponse(['message' => ucfirst($this->configurationHelper->getTranslateLocale($message)), 'success' => false]);
    }

    private function getCamelName(AbstractReferenceHelper $helper): string
    {
        return new UnicodeString($helper->getName())->camel()->toString();
    }

    /**
     * @param array<string, mixed> $data
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    private function getListResponse(AbstractReferenceHelper $helper, array $data): JsonResponse
    {
        $filter = $helper->getFilter();
        $list   = $helper->getList($filter);
        $plural = $this->getPluralName($helper);

        return new JsonResponse(
            [
                ...$data,
                'filter'   => $this->render($helper, '_partial/filter.html.twig', [...$helper->getFilterParameters($filter), 'filter' => $filter]),
                $plural    => $list,
                'template' => $this->render(
                    $helper, '_partial/template.html.twig', ['filter' => $filter, $plural => $list, 'totalNames' => $helper->getTotalNames()]
                )
            ]
        );
    }

    private function getPluralName(AbstractReferenceHelper $helper): string
    {
        return new EnglishInflector()->pluralize($this->getCamelName($helper))[0];
    }

    /**
     * @return array{directory: string, label: string, name: string, nameSortKey: string, permission: ?string, plural: string, route: string, title: string}
     */
    private function getReference(AbstractReferenceHelper $helper): array
    {
        $plural = $this->getPluralName($helper);

        return [
            'directory'   => $this->getTemplateDirectory($helper),
            'label'       => $helper->getName(),
            'name'        => $this->getCamelName($helper),
            'nameSortKey' => $helper->getNameSortKey(),
            'permission'  => $helper->getPermission(),
            'plural'      => $plural,
            'route'       => str_replace('_', '-', $helper->getName()),
            'title'       => new UnicodeString($plural)->snake()->toString()
        ];
    }

    private function getTemplateDirectory(AbstractReferenceHelper $helper): string
    {
        return ucfirst($this->getCamelName($helper));
    }

    /**
     * @param array<int|string, mixed> $parameters
     * @throws LoaderError|RuntimeError|SyntaxError
     */
    private function render(AbstractReferenceHelper $helper, string $file, array $parameters): string
    {
        return $this->twig->resolveTemplate([$this->getTemplateDirectory($helper) . '/' . $file, 'ReferenceList/' . $file])
            ->render([...$parameters, 'reference' => $this->getReference($helper)]);
    }
}
