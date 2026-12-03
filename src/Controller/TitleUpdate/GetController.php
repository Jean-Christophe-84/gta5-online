<?php

declare(strict_types=1);

namespace App\Controller\TitleUpdate;

use App\Entity\TitleUpdate;
use App\Helper\TitleUpdateHelper;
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
    #[Route(path: '/title-update/get', name: 'get_title-update')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getTitleUpdate(
        ReferenceListResponder $referenceListResponder, Request $request, TitleUpdateHelper $titleUpdateHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $titleUpdateHelper,
            [
                'add'    => TitleUpdate::PERMISSION_TITLE_UPDATE_ADD,
                'delete' => TitleUpdate::PERMISSION_TITLE_UPDATE_DELETE,
                'edit'   => TitleUpdate::PERMISSION_TITLE_UPDATE_EDIT
            ],
            $request
        );
    }
}
