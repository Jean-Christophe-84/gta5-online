<?php

namespace App\Controller\WeaponAcquisition;

use App\Entity\WeaponAcquisition;
use App\Entity\WeaponAcquisitionLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\WeaponAcquisitionHelper;
use App\Repository\WeaponAcquisitionRepository;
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
    #[Route(path: '/weapon-acquisition/form', name: 'form_weapon-acquisition', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager,
        ErrorResponder $errorResponder, ReferenceListResponder $referenceListResponder, Request $request,
        WeaponAcquisitionHelper $weaponAcquisitionHelper, WeaponAcquisitionRepository $weaponAcquisitionRepository,
    ): JsonResponse {
        $type = '' !== $request->request->get('weaponAcquisitionId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(WeaponAcquisition::PERMISSION_WEAPON_ACQUISITION_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $weaponAcquisition = $weaponAcquisitionRepository->find($request->request->get('weaponAcquisitionId'));
            } else {
                if (!$this->isGranted(WeaponAcquisition::PERMISSION_WEAPON_ACQUISITION_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $weaponAcquisition = new WeaponAcquisition();
            }

            $weaponAcquisitionLocale = $entityLocaleResolver->resolve($weaponAcquisition, WeaponAcquisitionLocale::class);
            $weaponAcquisitionLocale->setName(trim($request->request->get('name')));

            $weaponAcquisition->setPromotion((bool) $request->request->get('promotion'));

            $entityManager->persist($weaponAcquisitionLocale);
            $entityManager->persist($weaponAcquisition);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $weaponAcquisitionHelper, 'success_weapon_acquisition_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_weapon_acquisition_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
