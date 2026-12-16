<?php

declare(strict_types=1);

namespace App\Controller\Property;

use App\Entity\Property;
use App\Helper\ConfigurationHelper;
use App\Helper\PropertyHelper;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FilterController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/property/filter', name: 'filter_property')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function filter(ConfigurationHelper $configurationHelper, PropertyHelper $propertyHelper, Request $request): Response
    {
        if (!$this->isGranted(Property::PERMISSION_PROPERTY_VIEW)) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
            );
        }

        $propertyHelper->saveFilter($request->query);

        $parameters = $propertyHelper->getParameters($propertyHelper->getFilter());

        return new JsonResponse(
            [
                'filter'     => $this->renderView('Property/_partial/filter.html.twig', $parameters),
                'filterTwo'  => $this->renderView('Property/_partial/filter_two.html.twig', $parameters),
                'properties' => $parameters['properties'],
                'success'    => true,
                'summary'    => $this->renderView('_partial/summary.html.twig', ['entity' => 'properties', 'summary' => $parameters['summary']]),
                'template'   => $this->renderView('Property/_partial/template.html.twig', $parameters)
            ]
        );
    }
}
