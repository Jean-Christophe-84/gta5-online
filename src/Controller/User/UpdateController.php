<?php

declare(strict_types=1);

namespace App\Controller\User;

use App\Helper\ConfigurationHelper;
use App\Helper\UserHelper;
use App\Service\ErrorResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class UpdateController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/user/update', name: 'update_user', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function update(
        ConfigurationHelper $configurationHelper, ErrorResponder $errorResponder, Request $request, UserHelper $userHelper
    ): Response {
        $user = $userHelper->getUser((int)$request->request->get('userId'));

        if (!$user) {
            return new JsonResponse(['message' => ucfirst($configurationHelper->getTranslateLocale('a_technical_error_occurred')), 'success' => false]);
        }

        try {
            $userHelper->updateActive((int)$request->request->get('userId'), (bool)$request->request->get('active'));

            $filter = $userHelper->getFilter();
            $filterActives = $userHelper->getFilterActives($filter);
            $filterGroupGtaIds = $userHelper->getFilterGroupGtaIds($filter);
            $filterRoles = $userHelper->getFilterRoles($filter);
            $users = $userHelper->getUsers($filter);

            return new JsonResponse(
                [
                    'filter'   => $this->renderView(
                        'User/_partial/filter.html.twig',
                        [
                            'filter'            => $filter,
                            'filterActives'     => $filterActives,
                            'filterGroupGtaIds' => $filterGroupGtaIds,
                            'filterRoles'       => $filterRoles
                        ]
                    ),
                    'success'  => true,
                    'template' => $this->renderView(
                        'User/_partial/template.html.twig',
                        [
                            'filter'            => $filter,
                            'filterActives'     => $filterActives,
                            'filterGroupGtaIds' => $filterGroupGtaIds,
                            'filterRoles'       => $filterRoles,
                            'totalNames'        => $userHelper->getTotalNames(),
                            'users'             => $users
                        ]
                    ),
                    'users'    => $users
                ]
            );
        } catch (Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale('error_user_list', ['name' => $user['firstname'] . ' ' . $user['lastname']])
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
