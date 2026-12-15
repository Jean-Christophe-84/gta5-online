<?php

namespace App\Controller\Property;

use App\Entity\Property;
use App\Helper\ConfigurationHelper;
use App\Helper\PropertyHelper;
use App\Service\ErrorResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class UpdateController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|Exception
     */
    #[Route(path: '/property/update', name: 'update_property', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function update(
        ConfigurationHelper $configurationHelper, ErrorResponder $errorResponder, PropertyHelper $propertyHelper, Request $request
    ): Response {
        if (!$this->isGranted(Property::PERMISSION_PROPERTY_OWN)) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
            );
        }

        $property = $propertyHelper->getProperty((int)$request->request->get('propertyId'));

        if (!$property) {
            return new JsonResponse(['message' => ucfirst($configurationHelper->getTranslateLocale('a_technical_error_occurred')), 'success' => false]);
        }

        if ($message = $propertyHelper->getBusinessMaximumMessage(
            (int)$request->request->get('propertyId'), $property['businessId'] ?? null,
            (bool)$request->request->get('owned'), (bool)$request->request->get('wanted')
        )) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        if ($message = $propertyHelper->getParentPropertyMessage((int)$request->request->get('propertyId'), (bool)$request->request->get('owned'))) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            $propertyHelper->updateOwnership(
                (int)$request->request->get('propertyId'), (bool)$request->request->get('owned'), (bool)$request->request->get('wanted')
            );

            $parameters = $propertyHelper->getParameters($propertyHelper->getFilter());

            return new JsonResponse(
                [
                    'filter'     => $this->renderView('Property/_partial/filter.html.twig', $parameters),
                    'filterTwo'  => $this->renderView('Property/_partial/filter_two.html.twig', $parameters),
                    'message'    => ucfirst(
                        $configurationHelper->getTranslateLocale('success_property_list', ['name' => $property['name']])
                    ),
                    'properties' => $parameters['properties'],
                    'success'    => true,
                    'summary'    => $this->renderView('_partial/summary.html.twig', ['entity' => 'properties', 'summary' => $parameters['summary']]),
                    'template'   => $this->renderView('Property/_partial/template.html.twig', $parameters)
                ]
            );
        } catch (Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale('error_property_list', ['name' => $property['name']])
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
