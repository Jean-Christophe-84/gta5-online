<?php

namespace App\Controller\Property;

use App\Entity\Property;
use App\Entity\PropertyAcquisition;
use App\Entity\PropertyLocale;
use App\Entity\PropertyProperty;
use App\Entity\PropertyPropertyAcquisition;
use App\Entity\PropertyUser;
use App\Entity\User;
use App\Helper\ConfigurationHelper;
use App\Helper\PropertyHelper;
use App\Repository\BusinessRepository;
use App\Repository\PropertyAcquisitionRepository;
use App\Repository\PropertyAreaRepository;
use App\Repository\PropertyLocaleRepository;
use App\Repository\PropertyLocationRepository;
use App\Repository\PropertyPropertyAcquisitionRepository;
use App\Repository\PropertyPropertyRepository;
use App\Repository\PropertyRepository;
use App\Repository\PropertyTypeRepository;
use App\Repository\PropertyUserRepository;
use App\Repository\TitleUpdateRepository;
use App\Service\ErrorResponder;
use App\Service\LinkSynchronizer;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FormController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/property/form', name: 'form_property', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        BusinessRepository $businessRepository, ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager,
        ErrorResponder $errorResponder, LinkSynchronizer $linkSynchronizer, PropertyAcquisitionRepository $propertyAcquisitionRepository,
        PropertyAreaRepository $propertyAreaRepository,
        PropertyHelper $propertyHelper, PropertyLocaleRepository $propertyLocaleRepository, PropertyLocationRepository $propertyLocationRepository,
        PropertyPropertyAcquisitionRepository $propertyPropertyAcquisitionRepository, PropertyPropertyRepository $propertyPropertyRepository,
        PropertyRepository $propertyRepository, PropertyTypeRepository $propertyTypeRepository, PropertyUserRepository $propertyUserRepository,
        Request $request, TitleUpdateRepository $titleUpdateRepository,
    ): Response {
        $type = '' !== $request->request->get('propertyId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage(
            $request, [
                'name' => 'please_enter_the_name',
                'price' => 'please_enter_the_price',
            ]
        )) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        if ($message = $configurationHelper->getPromotionMessage($request, $propertyAcquisitionRepository, 'propertyAcquisitionIds')) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        $business = $propertyHelper->getBusinessMaximums()[(int) $request->request->get('businessId')] ?? null;

        if ($business && $request->request->get('propertyTypeId') && (int) $business['propertyTypeId'] !== (int) $request->request->get('propertyTypeId')) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('the_business_does_not_match_the_property_type')), 'success' => false]
            );
        }

        if ($message = $propertyHelper->getBusinessMaximumMessage(
            (int) $request->request->get('propertyId') ?: null, (int) $request->request->get('businessId') ?: null,
            (bool) $request->request->get('owned'), (bool) $request->request->get('wanted')
        )) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        if ($message = $propertyHelper->getParentPropertyMessage(
            (int) $request->request->get('propertyId') ?: null, (bool) $request->request->get('owned')
        )) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ($request->request->get('propertyTypeId')) {
                $propertyType = $propertyTypeRepository->find($request->request->get('propertyTypeId'));
            } else {
                $propertyType = null;
            }

            if ($request->request->get('businessId')) {
                $business = $businessRepository->find($request->request->get('businessId'));
            } else {
                $business = null;
            }

            if ($request->request->get('propertyAreaId')) {
                $propertyArea = $propertyAreaRepository->find($request->request->get('propertyAreaId'));
            } else {
                $propertyArea = null;
            }

            if ($request->request->get('propertyLocationId')) {
                $propertyLocation = $propertyLocationRepository->find($request->request->get('propertyLocationId'));
            } else {
                $propertyLocation = null;
            }

            if ($request->request->get('titleUpdateId')) {
                $titleUpdate = $titleUpdateRepository->find($request->request->get('titleUpdateId'));
            } else {
                $titleUpdate = null;
            }

            if ('update' === $type) {
                if (!$this->isGranted(Property::PERMISSION_PROPERTY_EDIT)) {
                    return new JsonResponse(
                        ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                    );
                }

                $property = $propertyRepository->find($request->request->get('propertyId'));
            } else {
                if (!$this->isGranted(Property::PERMISSION_PROPERTY_ADD)) {
                    return new JsonResponse(
                        ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                    );
                }

                $property = new Property();
            }

            /** @var User $user */
            $user = $this->getUser();
            $propertyLocale = $propertyLocaleRepository->findOneBy(['property' => $property, 'locale' => $user->getLocale()]);

            if (trim($request->request->get('comment'))) {
                if (!$propertyLocale instanceof PropertyLocale) {
                    $propertyLocale = new PropertyLocale();
                    $propertyLocale->setProperty($property);
                    $propertyLocale->setLocale($user->getLocale());
                }

                $propertyLocale->setComment(trim($request->request->get('comment')));

                $entityManager->persist($propertyLocale);
            } else {
                if ($propertyLocale instanceof PropertyLocale) {
                    $entityManager->remove($propertyLocale);
                }
            }

            $propertyUser = $propertyUserRepository->findOneBy(['user' => $user, 'property' => $property]);

            if (!$propertyUser instanceof PropertyUser) {
                $propertyUser = new PropertyUser();
                $propertyUser->setUser($user);
                $propertyUser->setProperty($property);
            }

            $propertyUser->setOwned($request->request->get('owned'));
            $propertyUser->setWanted($request->request->get('wanted'));

            $entityManager->persist($propertyUser);

            $property->setName(trim($request->request->get('name')));
            $property->setPropertyType($propertyType);
            $property->setBusiness($business);
            $property->setPropertyArea($propertyArea);
            $property->setPropertyLocation($propertyLocation);
            $property->setTitleUpdate($titleUpdate);
            $property->setPrice($request->request->get('price'));
            $property->setDiscountedPrice($request->request->get('discountedPrice') ?: null);
            $property->setDiscountedPercentage($request->request->get('discountedPercentage') ?: null);
            $property->setCapacityVehicles($request->request->get('capacityVehicles') ?: null);
            $property->setCapacityBicycles($request->request->get('capacityBicycles') ?: null);

            if ($this->isGranted('ROLE_ADMIN')) {
                $property->setUrl($request->request->get('url') ?: null);
            }

            $entityManager->persist($property);
            $entityManager->flush();

            $linkSynchronizer->syncIds(
                $propertyPropertyAcquisitionRepository->findBy(['property' => $property]), 'PropertyAcquisition',
                PropertyAcquisition::class, $request->request->all('propertyAcquisitionIds'),
                fn (PropertyAcquisition $propertyAcquisition) => new PropertyPropertyAcquisition()->setProperty($property)->setPropertyAcquisition(
                    $propertyAcquisition
                )
            );
            $linkSynchronizer->syncIds(
                $propertyPropertyRepository->findBy(['propertyOne' => $property]), 'PropertyTwo', Property::class,
                $request->request->all('propertyTwoIds'),
                fn (Property $propertyTwo) => new PropertyProperty()->setPropertyOne($property)->setPropertyTwo($propertyTwo)
            );

            $entityManager->flush();

            $parameters = $propertyHelper->getParameters($propertyHelper->getFilter());

            return new JsonResponse(
                [
                    'filter' => $this->renderView('Property/_partial/filter.html.twig', $parameters),
                    'filterTwo' => $this->renderView('Property/_partial/filter_two.html.twig', $parameters),
                    'message' => ucfirst(
                        $configurationHelper->getTranslateLocale(
                            'success_property_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                        )
                    ),
                    'properties' => $parameters['properties'],
                    'success' => true,
                    'summary' => $this->renderView('_partial/summary.html.twig', ['entity' => 'properties', 'summary' => $parameters['summary']]),
                    'template' => $this->renderView('Property/_partial/template.html.twig', $parameters),
                ]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_property_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
