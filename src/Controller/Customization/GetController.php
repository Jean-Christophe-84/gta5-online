<?php

declare(strict_types=1);

namespace App\Controller\Customization;

use App\Entity\Customization;
use App\Helper\CustomizationHelper;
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
    #[Route(path: '/customization/get', name: 'get_customization')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getCustomization(
        ReferenceListResponder $referenceListResponder, Request $request, CustomizationHelper $customizationHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $customizationHelper,
            [
                'add'    => Customization::PERMISSION_CUSTOMIZATION_ADD,
                'delete' => Customization::PERMISSION_CUSTOMIZATION_DELETE,
                'edit'   => Customization::PERMISSION_CUSTOMIZATION_EDIT
            ],
            $request
        );
    }
}
