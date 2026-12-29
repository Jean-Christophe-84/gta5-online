<?php

namespace App\Controller\Vehicle;

use App\Entity\DeliveryMethod;
use App\Entity\ModificationLocation;
use App\Entity\StorageLocation;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Entity\VehicleAcquisition;
use App\Entity\VehicleClass;
use App\Entity\VehicleDeliveryMethod;
use App\Entity\VehicleLocale;
use App\Entity\VehicleModificationLocation;
use App\Entity\VehicleStorageLocation;
use App\Entity\VehicleUser;
use App\Entity\VehicleVehicle;
use App\Entity\VehicleVehicleAcquisition;
use App\Entity\VehicleVehicleClass;
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleHelper;
use App\Repository\PropertyRepository;
use App\Repository\TitleUpdateRepository;
use App\Repository\VehicleAcquisitionRepository;
use App\Repository\VehicleDeliveryMethodRepository;
use App\Repository\VehicleDrivetrainRepository;
use App\Repository\VehicleLocaleRepository;
use App\Repository\VehicleManufacturerRepository;
use App\Repository\VehicleModificationLocationRepository;
use App\Repository\VehicleRepository;
use App\Repository\VehicleStorageLocationRepository;
use App\Repository\VehicleUserRepository;
use App\Repository\VehicleVehicleAcquisitionRepository;
use App\Repository\VehicleVehicleClassRepository;
use App\Repository\VehicleVehicleRepository;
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
    #[Route(path: '/vehicle/form', name: 'form_vehicle', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        LinkSynchronizer $linkSynchronizer, PropertyRepository $propertyRepository, Request $request, TitleUpdateRepository $titleUpdateRepository,
        VehicleAcquisitionRepository $vehicleAcquisitionRepository, VehicleDeliveryMethodRepository $vehicleDeliveryMethodRepository,
        VehicleDrivetrainRepository $vehicleDrivetrainRepository,
        VehicleHelper $vehicleHelper, VehicleLocaleRepository $vehicleLocaleRepository, VehicleManufacturerRepository $vehicleManufacturerRepository,
        VehicleModificationLocationRepository $vehicleModificationLocationRepository, VehicleRepository $vehicleRepository,
        VehicleStorageLocationRepository $vehicleStorageLocationRepository, VehicleUserRepository $vehicleUserRepository,
        VehicleVehicleAcquisitionRepository $vehicleVehicleAcquisitionRepository, VehicleVehicleClassRepository $vehicleVehicleClassRepository,
        VehicleVehicleRepository $vehicleVehicleRepository,
    ): Response {
        $type = '' !== $request->request->get('vehicleId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage(
            $request, ['name' => 'please_enter_the_name', 'titleUpdateId' => 'please_enter_the_title_update']
        )) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        if ($message = $configurationHelper->getPromotionMessage($request, $vehicleAcquisitionRepository, 'vehicleAcquisitionIds')) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ($request->request->get('vehicleManufacturerId')) {
                $vehicleManufacturer = $vehicleManufacturerRepository->find($request->request->get('vehicleManufacturerId'));
            } else {
                $vehicleManufacturer = null;
            }

            if ($request->request->get('propertyId')) {
                $property = $propertyRepository->find($request->request->get('propertyId'));
            } else {
                $property = null;
            }

            if ($request->request->get('wantedPropertyId')) {
                $wantedProperty = $propertyRepository->find($request->request->get('wantedPropertyId'));
            } else {
                $wantedProperty = null;
            }

            if ($request->request->get('vehicleDrivetrainId')) {
                $vehicleDrivetrain = $vehicleDrivetrainRepository->find($request->request->get('vehicleDrivetrainId'));
            } else {
                $vehicleDrivetrain = null;
            }

            if ($request->request->get('titleUpdateId')) {
                $titleUpdate = $titleUpdateRepository->find($request->request->get('titleUpdateId'));
            } else {
                $titleUpdate = null;
            }

            if ('update' === $type) {
                if (!$this->isGranted(Vehicle::PERMISSION_VEHICLE_EDIT)) {
                    return new JsonResponse(
                        ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                    );
                }

                $vehicle = $vehicleRepository->find($request->request->get('vehicleId'));
            } else {
                if (!$this->isGranted(Vehicle::PERMISSION_VEHICLE_ADD)) {
                    return new JsonResponse(
                        ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                    );
                }

                $vehicle = new Vehicle();
            }

            /** @var User $user */
            $user = $this->getUser();
            $vehicleLocale = $vehicleLocaleRepository->findOneBy(['vehicle' => $vehicle, 'locale' => $user->getLocale()]);

            if (trim($request->request->get('comment')) || trim($request->request->get('unlockVehicle'))) {
                if (!$vehicleLocale instanceof VehicleLocale) {
                    $vehicleLocale = new VehicleLocale();
                    $vehicleLocale->setVehicle($vehicle);
                    $vehicleLocale->setLocale($user->getLocale());
                }

                $vehicleLocale->setComment(trim($request->request->get('comment')));
                $vehicleLocale->setUnlockVehicle(trim($request->request->get('unlockVehicle')));

                $entityManager->persist($vehicleLocale);
            } else {
                if ($vehicleLocale instanceof VehicleLocale) {
                    $entityManager->remove($vehicleLocale);
                }
            }

            $vehicleUser = $vehicleUserRepository->findOneBy(['user' => $user, 'vehicle' => $vehicle]);

            if (!$vehicleUser instanceof VehicleUser) {
                $vehicleUser = new VehicleUser();
                $vehicleUser->setUser($user);
                $vehicleUser->setVehicle($vehicle);
            }

            $vehicleUser->setOwned($request->request->get('owned'));
            $vehicleUser->setProperty('0' !== $request->request->get('owned') ? $property : null);
            $vehicleUser->setWantedProperty($wantedProperty);

            $entityManager->persist($vehicleUser);

            $vehicle->setName(trim($request->request->get('name')));
            $vehicle->setVehicleManufacturer($vehicleManufacturer);
            $vehicle->setEvolution($request->request->get('evolution'));
            $vehicle->setPrice($request->request->get('price') ?: null);
            $vehicle->setDiscountedPrice($request->request->get('discountedPrice') ?: null);
            $vehicle->setDiscountedPercentage($request->request->get('discountedPercentage') ?: null);

            if ($request->request->get('topSpeedKilometers')) {
                $topSpeedMiles = round((float) $request->request->get('topSpeedKilometers') / 1.609344, 2);
                $topSpeedKilometers = $request->request->get('topSpeedKilometers');
            } else {
                $topSpeedMiles = null;
                $topSpeedKilometers = null;
            }
            $vehicle->setTopSpeedMiles($topSpeedMiles);
            $vehicle->setTopSpeedKilometers($topSpeedKilometers);

            if ($request->request->get('topSpeedKilometersMaximum')) {
                $topSpeedMilesMaximum = round((float) $request->request->get('topSpeedKilometersMaximum') / 1.609344, 2);
                $topSpeedKilometersMaximum = $request->request->get('topSpeedKilometersMaximum');
            } else {
                $topSpeedMilesMaximum = null;
                $topSpeedKilometersMaximum = null;
            }
            $vehicle->setTopSpeedMilesMaximum($topSpeedMilesMaximum);
            $vehicle->setTopSpeedKilometersMaximum($topSpeedKilometersMaximum);
            $vehicle->setWeight($request->request->get('weight') ?: null);
            $vehicle->setSeats($request->request->get('seats') ?: null);
            $vehicle->setGears($request->request->get('gears') ?: null);
            $vehicle->setOptimized($request->request->get('optimized'));
            $vehicle->setVehicleDrivetrain($vehicleDrivetrain);
            $vehicle->setTitleUpdate($titleUpdate);
            $vehicle->setSpeed($request->request->get('speed') ?: null);
            $vehicle->setAcceleration($request->request->get('acceleration') ?: null);
            $vehicle->setBraking($request->request->get('braking') ?: null);
            $vehicle->setHandling($request->request->get('handling') ?: null);

            if ($this->isGranted('ROLE_ADMIN')) {
                $vehicle->setUrl(trim($request->request->get('url')) ?: null);
            }

            $vehicle->setRealLifeVehicle(trim($request->request->get('realLifeVehicle')) ?: null);

            $entityManager->persist($vehicle);
            $entityManager->flush();

            $linkSynchronizer->syncIds(
                $vehicleVehicleRepository->findBy(['vehicleTwo' => $vehicle]), 'VehicleOne', Vehicle::class,
                $request->request->all('vehicleOneIds'), fn (Vehicle $vehicleOne) => new VehicleVehicle()->setVehicleOne($vehicleOne)->setVehicleTwo($vehicle)
            );
            $linkSynchronizer->syncIds(
                $vehicleVehicleClassRepository->findBy(['vehicle' => $vehicle]), 'VehicleClass', VehicleClass::class,
                $request->request->all('vehicleClassIds'),
                fn (VehicleClass $vehicleClass) => new VehicleVehicleClass()->setVehicle($vehicle)->setVehicleClass($vehicleClass)
            );
            $linkSynchronizer->syncIds(
                $vehicleVehicleAcquisitionRepository->findBy(['vehicle' => $vehicle]), 'VehicleAcquisition',
                VehicleAcquisition::class, $request->request->all('vehicleAcquisitionIds'),
                fn (VehicleAcquisition $vehicleAcquisition) => new VehicleVehicleAcquisition()->setVehicle($vehicle)->setVehicleAcquisition($vehicleAcquisition)
            );
            $linkSynchronizer->syncIds(
                $vehicleStorageLocationRepository->findBy(['vehicle' => $vehicle]), 'StorageLocation', StorageLocation::class,
                $request->request->all('storageLocationIds'),
                fn (StorageLocation $storageLocation) => new VehicleStorageLocation()->setVehicle($vehicle)->setStorageLocation($storageLocation)
            );
            $linkSynchronizer->syncIds(
                $vehicleDeliveryMethodRepository->findBy(['vehicle' => $vehicle]), 'DeliveryMethod', DeliveryMethod::class,
                $request->request->all('deliveryMethodIds'),
                fn (DeliveryMethod $deliveryMethod) => new VehicleDeliveryMethod()->setVehicle($vehicle)->setDeliveryMethod($deliveryMethod)
            );
            $linkSynchronizer->syncIds(
                $vehicleModificationLocationRepository->findBy(['vehicle' => $vehicle]), 'ModificationLocation',
                ModificationLocation::class, $request->request->all('modificationLocationIds'),
                fn (ModificationLocation $modificationLocation) => new VehicleModificationLocation()->setVehicle($vehicle)->setModificationLocation(
                    $modificationLocation
                )
            );

            $entityManager->flush();

            if ($request->request->get('owned')) {
                $vehicleHelper->releaseLinkedEvolutions($vehicle->id);
            }

            $parameters = $vehicleHelper->getParameters($vehicleHelper->getFilter());

            return new JsonResponse(
                [
                    'filter' => $this->renderView('Vehicle/_partial/filter.html.twig', $parameters),
                    'filterTwo' => $this->renderView('Vehicle/_partial/filter_two.html.twig', $parameters),
                    'message' => ucfirst(
                        $configurationHelper->getTranslateLocale(
                            'success_vehicle_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                        )
                    ),
                    'success' => true,
                    'summary' => $this->renderView('_partial/summary.html.twig', ['entity' => 'vehicles', 'summary' => $parameters['summary']]),
                    'template' => $this->renderView('Vehicle/_partial/template.html.twig', $parameters),
                    'vehicles' => $parameters['vehicles'],
                ]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_vehicle_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
