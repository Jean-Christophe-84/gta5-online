<?php

namespace App\Controller\PropertyType;

use App\Entity\PropertyType;
use App\Entity\PropertyTypeLocale;
use App\Entity\PropertyTypeStorageLocation;
use App\Entity\StorageLocation;
use App\Helper\ConfigurationHelper;
use App\Helper\PropertyTypeHelper;
use App\Repository\PropertyTypeRepository;
use App\Repository\PropertyTypeStorageLocationRepository;
use App\Repository\StorageLocationRepository;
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
    #[Route(path: '/property-type/form', name: 'form_property-type', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager,
        ErrorResponder $errorResponder, PropertyTypeHelper $propertyTypeHelper, PropertyTypeRepository $propertyTypeRepository,
        PropertyTypeStorageLocationRepository $propertyTypeStorageLocationRepository, ReferenceListResponder $referenceListResponder,
        Request $request, StorageLocationRepository $storageLocationRepository,
    ): JsonResponse {
        $type = '' !== $request->request->get('propertyTypeId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(PropertyType::PERMISSION_PROPERTY_TYPE_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $propertyType = $propertyTypeRepository->find($request->request->get('propertyTypeId'));
            } else {
                if (!$this->isGranted(PropertyType::PERMISSION_PROPERTY_TYPE_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $propertyType = new PropertyType();
            }

            $propertyTypeLocale = $entityLocaleResolver->resolve($propertyType, PropertyTypeLocale::class);
            $propertyTypeLocale->setName(trim($request->request->get('name')));

            $entityManager->persist($propertyTypeLocale);
            $entityManager->persist($propertyType);
            $entityManager->flush();

            $propertyTypeStorageLocationDb = $configurationHelper->indexByEntityId(
                $propertyTypeStorageLocationRepository->findBy(['propertyType' => $propertyType]), 'StorageLocation'
            );

            foreach ($request->request->all('storageLocationIds') as $storageLocationId) {
                if (isset($propertyTypeStorageLocationDb[$storageLocationId])) {
                    unset($propertyTypeStorageLocationDb[$storageLocationId]);
                } elseif (($storageLocation = $storageLocationRepository->find($storageLocationId)) instanceof StorageLocation) {
                    $entityManager->persist(new PropertyTypeStorageLocation()->setPropertyType($propertyType)->setStorageLocation($storageLocation));
                }
            }

            foreach ($propertyTypeStorageLocationDb as $propertyTypeStorageLocationToRemove) {
                $entityManager->remove($propertyTypeStorageLocationToRemove);
            }

            $entityManager->flush();

            return $referenceListResponder->saved(
                $propertyTypeHelper, 'success_property_type_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_property_type_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
