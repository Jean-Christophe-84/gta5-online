<?php

declare(strict_types=1);

namespace App\Controller\PropertyAcquisition;

use App\Entity\PropertyAcquisition;
use App\Helper\PropertyAcquisitionHelper;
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
    #[Route(path: '/property-acquisition/delete', name: 'delete_property-acquisition', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function delete(
        ReferenceListResponder $referenceListResponder, Request $request, PropertyAcquisitionHelper $propertyAcquisitionHelper,
    ): JsonResponse {
        return $referenceListResponder->delete($propertyAcquisitionHelper, PropertyAcquisition::PERMISSION_PROPERTY_ACQUISITION_DELETE, $request);
    }
}
