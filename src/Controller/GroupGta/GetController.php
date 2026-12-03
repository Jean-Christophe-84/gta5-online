<?php

declare(strict_types=1);

namespace App\Controller\GroupGta;

use App\Helper\GroupGtaHelper;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class GetController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/group-gta/get', name: 'get_group-gta')]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function getGroupGta(GroupGtaHelper $groupGtaHelper, ReferenceListResponder $referenceListResponder, Request $request): JsonResponse
    {
        return $referenceListResponder->get(
            $groupGtaHelper,
            [
                'add'    => 'ROLE_ADMIN',
                'delete' => 'ROLE_ADMIN',
                'edit'   => 'ROLE_ADMIN'
            ],
            $request
        );
    }
}
