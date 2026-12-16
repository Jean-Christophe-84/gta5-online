<?php

declare(strict_types=1);

namespace App\Controller\ModificationLocation;

use App\Entity\ModificationLocation;
use App\Helper\ModificationLocationHelper;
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

class FilterController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/modification-location/filter', name: 'filter_modification-location')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function filter(
        ReferenceListResponder $referenceListResponder, Request $request, ModificationLocationHelper $modificationLocationHelper,
    ): JsonResponse {
        return $referenceListResponder->filter($modificationLocationHelper, ModificationLocation::PERMISSION_MODIFICATION_LOCATION_VIEW, $request);
    }
}
