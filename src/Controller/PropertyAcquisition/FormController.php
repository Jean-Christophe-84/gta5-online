<?php

namespace App\Controller\PropertyAcquisition;

use App\Entity\PropertyAcquisition;
use App\Entity\PropertyAcquisitionLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\PropertyAcquisitionHelper;
use App\Repository\PropertyAcquisitionRepository;
use App\Service\EntityLocaleResolver;
use App\Service\ErrorResponder;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FormController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/property-acquisition/form', name: 'form_property-acquisition', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager,
        ErrorResponder $errorResponder, PropertyAcquisitionHelper $propertyAcquisitionHelper,
        PropertyAcquisitionRepository $propertyAcquisitionRepository, ReferenceListResponder $referenceListResponder, Request $request,
    ): JsonResponse {
        $type = '' !== $request->request->get('propertyAcquisitionId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(PropertyAcquisition::PERMISSION_PROPERTY_ACQUISITION_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $propertyAcquisition = $propertyAcquisitionRepository->find($request->request->get('propertyAcquisitionId'));
            } else {
                if (!$this->isGranted(PropertyAcquisition::PERMISSION_PROPERTY_ACQUISITION_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $propertyAcquisition = new PropertyAcquisition();
            }

            $propertyAcquisitionLocale = $entityLocaleResolver->resolve($propertyAcquisition, PropertyAcquisitionLocale::class);
            $propertyAcquisitionLocale->setName(trim($request->request->get('name')));

            $propertyAcquisition->setPromotion((bool) $request->request->get('promotion'));

            $entityManager->persist($propertyAcquisitionLocale);
            $entityManager->persist($propertyAcquisition);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $propertyAcquisitionHelper, 'success_property_acquisition_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_property_acquisition_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
