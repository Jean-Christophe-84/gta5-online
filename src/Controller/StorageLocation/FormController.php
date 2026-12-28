<?php

namespace App\Controller\StorageLocation;

use App\Entity\StorageLocation;
use App\Entity\StorageLocationLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\StorageLocationHelper;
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
    #[Route(path: '/storage-location/form', name: 'form_storage-location', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager,
        ErrorResponder $errorResponder, ReferenceListResponder $referenceListResponder, Request $request,
        StorageLocationHelper $storageLocationHelper, StorageLocationRepository $storageLocationRepository,
    ): JsonResponse {
        $type = '' !== $request->request->get('storageLocationId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(StorageLocation::PERMISSION_STORAGE_LOCATION_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $storageLocation = $storageLocationRepository->find($request->request->get('storageLocationId'));
            } else {
                if (!$this->isGranted(StorageLocation::PERMISSION_STORAGE_LOCATION_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $storageLocation = new StorageLocation();
            }

            $storageLocationLocale = $entityLocaleResolver->resolve($storageLocation, StorageLocationLocale::class);
            $storageLocationLocale->setName(trim($request->request->get('name')));

            $storageLocation->setPropertyRequired((bool) $request->request->get('propertyRequired'));

            $entityManager->persist($storageLocationLocale);
            $entityManager->persist($storageLocation);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $storageLocationHelper, 'success_storage_location_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_storage_location_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
