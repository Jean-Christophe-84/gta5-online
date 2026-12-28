<?php

namespace App\Controller\Weapon;

use App\Entity\User;
use App\Entity\Weapon;
use App\Helper\ConfigurationHelper;
use App\Helper\WeaponHelper;
use App\Repository\CustomizationLocaleRepository;
use App\Repository\LocaleRepository;
use App\Repository\TitleUpdateRepository;
use App\Repository\WeaponAcquisitionLocaleRepository;
use App\Repository\WeaponClassLocaleRepository;
use App\Repository\WeaponLocaleRepository;
use App\Repository\WeaponManufacturerRepository;
use App\Service\DeletionResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class GetController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/weapon/get', name: 'get_weapon')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getWeapon(
        ConfigurationHelper $configurationHelper, CustomizationLocaleRepository $customizationLocaleRepository, DeletionResponder $deletionResponder,
        LocaleRepository $localeRepository, Request $request, TitleUpdateRepository $titleUpdateRepository,
        WeaponAcquisitionLocaleRepository $weaponAcquisitionLocaleRepository, WeaponClassLocaleRepository $weaponClassLocaleRepository,
        WeaponHelper $weaponHelper, WeaponLocaleRepository $weaponLocaleRepository, WeaponManufacturerRepository $weaponManufacturerRepository,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $delete = $request->query->getBoolean('delete');

        if ($request->query->get('weaponId')) {
            if (!$this->isGranted($delete ? Weapon::PERMISSION_WEAPON_DELETE : Weapon::PERMISSION_WEAPON_EDIT)) {
                return new JsonResponse(
                    ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                );
            }

            $weapon = $weaponHelper->getWeapon($request->query->getInt('weaponId'));
        } else {
            if ($delete || !$this->isGranted(Weapon::PERMISSION_WEAPON_ADD)) {
                return new JsonResponse(
                    ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                );
            }

            $weapon = null;
        }

        $locale = $localeRepository->find($user->getLocale()->id);

        $template = $this->renderView(
            'Weapon/_partial/body.html.twig',
            [
                'customizationLocales' => $customizationLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'titleUpdates' => $titleUpdateRepository->findBy([], ['name' => 'ASC']),
                'weapon' => $weapon,
                'weaponAcquisitionLocales' => $weaponAcquisitionLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'weaponClassLocales' => $weaponClassLocaleRepository->findBy(
                    ['locale' => $locale], ['name' => 'ASC']
                ),
                'weaponManufacturers' => $weaponManufacturerRepository->findBy([], ['name' => 'ASC']),
                'weaponOneLocales' => $weaponLocaleRepository->findBy([], ['name' => 'ASC']),
            ]
        );

        if ($delete) {
            return $deletionResponder->json($template, $weaponHelper->getDeletion((int) $request->query->get('weaponId')));
        }

        return new JsonResponse(['success' => true, 'template' => $template]);
    }
}
