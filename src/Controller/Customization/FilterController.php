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

class FilterController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/customization/filter', name: 'filter_customization')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function filter(ReferenceListResponder $referenceListResponder, Request $request, CustomizationHelper $customizationHelper): JsonResponse
    {
        return $referenceListResponder->filter($customizationHelper, Customization::PERMISSION_CUSTOMIZATION_VIEW, $request);
    }
}
