<?php

declare(strict_types=1);

namespace App\Controller\PropertyType;

use App\Entity\PropertyType;
use App\Helper\PropertyTypeHelper;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class IndexController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/property-types', name: 'property-types')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function index(PropertyTypeHelper $propertyTypeHelper, ReferenceListResponder $referenceListResponder): Response
    {
        return $referenceListResponder->index($propertyTypeHelper, PropertyType::PERMISSION_PROPERTY_TYPE_VIEW);
    }
}
