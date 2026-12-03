<?php

declare(strict_types=1);

namespace App\Controller\PropertyType;

use App\Entity\PropertyType;
use App\Helper\PropertyTypeHelper;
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
    #[Route(path: '/property-type/get', name: 'get_property-type')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getPropertyType(
        PropertyTypeHelper $propertyTypeHelper, ReferenceListResponder $referenceListResponder, Request $request
    ): JsonResponse {
        return $referenceListResponder->get(
            $propertyTypeHelper,
            [
                'add'    => PropertyType::PERMISSION_PROPERTY_TYPE_ADD,
                'delete' => PropertyType::PERMISSION_PROPERTY_TYPE_DELETE,
                'edit'   => PropertyType::PERMISSION_PROPERTY_TYPE_EDIT
            ],
            $request
        );
    }
}
