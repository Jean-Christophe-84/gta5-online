<?php

namespace App\Controller\WeaponManufacturer;

use App\Entity\WeaponManufacturer;
use App\Helper\ConfigurationHelper;
use App\Helper\WeaponManufacturerHelper;
use App\Repository\WeaponManufacturerRepository;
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
    #[Route(path: '/weapon-manufacturer/form', name: 'form_weapon-manufacturer', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        ReferenceListResponder $referenceListResponder, Request $request, WeaponManufacturerHelper $weaponManufacturerHelper,
        WeaponManufacturerRepository $weaponManufacturerRepository,
    ): JsonResponse {
        $type = '' !== $request->request->get('weaponManufacturerId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(WeaponManufacturer::PERMISSION_WEAPON_MANUFACTURER_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $weaponManufacturer =
                    $weaponManufacturerRepository->find($request->request->get('weaponManufacturerId'));
            } else {
                if (!$this->isGranted(WeaponManufacturer::PERMISSION_WEAPON_MANUFACTURER_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $weaponManufacturer = new WeaponManufacturer();
            }
            $weaponManufacturer->setName(trim($request->request->get('name')));

            $entityManager->persist($weaponManufacturer);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $weaponManufacturerHelper, 'success_weapon_manufacturer_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_weapon_manufacturer_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
