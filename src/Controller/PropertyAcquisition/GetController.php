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

class GetController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/property-acquisition/get', name: 'get_property-acquisition')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getPropertyAcquisition(
        ReferenceListResponder $referenceListResponder, Request $request, PropertyAcquisitionHelper $propertyAcquisitionHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $propertyAcquisitionHelper,
            [
                'add'    => PropertyAcquisition::PERMISSION_PROPERTY_ACQUISITION_ADD,
                'delete' => PropertyAcquisition::PERMISSION_PROPERTY_ACQUISITION_DELETE,
                'edit'   => PropertyAcquisition::PERMISSION_PROPERTY_ACQUISITION_EDIT
            ],
            $request
        );
    }
}
