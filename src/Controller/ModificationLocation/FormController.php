<?php

namespace App\Controller\ModificationLocation;

use App\Entity\ModificationLocation;
use App\Entity\ModificationLocationLocale;
use App\Entity\User;
use App\Helper\ConfigurationHelper;
use App\Helper\ModificationLocationHelper;
use App\Repository\LocaleRepository;
use App\Repository\ModificationLocationLocaleRepository;
use App\Repository\ModificationLocationRepository;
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
    #[Route(path: '/modification-location/form', name: 'form_modification-location', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        LocaleRepository $localeRepository, ModificationLocationHelper $modificationLocationHelper,
        ModificationLocationLocaleRepository $modificationLocationLocaleRepository, ModificationLocationRepository $modificationLocationRepository,
        ReferenceListResponder $referenceListResponder, Request $request,
    ): JsonResponse {
        $type = '' !== $request->request->get('modificationLocationId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            /** @var User $user */
            $user = $this->getUser();

            if ('update' === $type) {
                if (!$this->isGranted(ModificationLocation::PERMISSION_MODIFICATION_LOCATION_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $modificationLocation = $modificationLocationRepository->find($request->request->get('modificationLocationId'));
            } else {
                if (!$this->isGranted(ModificationLocation::PERMISSION_MODIFICATION_LOCATION_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $modificationLocation = new ModificationLocation();
            }

            $locale = $localeRepository->find($user->getLocale()->id);

            if (!($modificationLocationLocale =
                $modificationLocationLocaleRepository->findOneBy(
                    ['modificationLocation' => $modificationLocation, 'locale' => $locale]
                )) instanceof ModificationLocationLocale
            ) {
                $modificationLocationLocale = new ModificationLocationLocale();
                $modificationLocationLocale->setModificationLocation($modificationLocation);
                $modificationLocationLocale->setLocale($locale);
            }
            $modificationLocationLocale->setName(trim($request->request->get('name')));

            $entityManager->persist($modificationLocationLocale);
            $entityManager->persist($modificationLocation);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $modificationLocationHelper, 'success_modification_location_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_modification_location_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
