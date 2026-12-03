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

class DeleteController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/property-type/delete', name: 'delete_property-type', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function delete(PropertyTypeHelper $propertyTypeHelper, ReferenceListResponder $referenceListResponder, Request $request): JsonResponse
    {
        return $referenceListResponder->delete($propertyTypeHelper, PropertyType::PERMISSION_PROPERTY_TYPE_DELETE, $request);
    }
}
