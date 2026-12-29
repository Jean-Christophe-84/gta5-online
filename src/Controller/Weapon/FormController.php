<?php

namespace App\Controller\Weapon;

use App\Entity\Customization;
use App\Entity\User;
use App\Entity\Weapon;
use App\Entity\WeaponAcquisition;
use App\Entity\WeaponClass;
use App\Entity\WeaponCustomization;
use App\Entity\WeaponLocale;
use App\Entity\WeaponUser;
use App\Entity\WeaponWeapon;
use App\Entity\WeaponWeaponAcquisition;
use App\Entity\WeaponWeaponClass;
use App\Helper\ConfigurationHelper;
use App\Helper\WeaponHelper;
use App\Repository\TitleUpdateRepository;
use App\Repository\WeaponAcquisitionRepository;
use App\Repository\WeaponCustomizationRepository;
use App\Repository\WeaponLocaleRepository;
use App\Repository\WeaponManufacturerRepository;
use App\Repository\WeaponRepository;
use App\Repository\WeaponUserRepository;
use App\Repository\WeaponWeaponAcquisitionRepository;
use App\Repository\WeaponWeaponClassRepository;
use App\Repository\WeaponWeaponRepository;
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
    #[Route(path: '/weapon/form', name: 'form_weapon', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        LinkSynchronizer $linkSynchronizer, Request $request, TitleUpdateRepository $titleUpdateRepository,
        WeaponAcquisitionRepository $weaponAcquisitionRepository,
        WeaponCustomizationRepository $weaponCustomizationRepository, WeaponHelper $weaponHelper, WeaponLocaleRepository $weaponLocaleRepository,
        WeaponManufacturerRepository $weaponManufacturerRepository, WeaponRepository $weaponRepository, WeaponUserRepository $weaponUserRepository,
        WeaponWeaponAcquisitionRepository $weaponWeaponAcquisitionRepository, WeaponWeaponClassRepository $weaponWeaponClassRepository,
        WeaponWeaponRepository $weaponWeaponRepository,
    ): Response {
        $type = '' !== $request->request->get('weaponId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        if ($message = $configurationHelper->getPromotionMessage($request, $weaponAcquisitionRepository, 'weaponAcquisitionIds')) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ($request->request->get('weaponManufacturerId')) {
                $weaponManufacturer = $weaponManufacturerRepository->find($request->request->get('weaponManufacturerId'));
            } else {
                $weaponManufacturer = null;
            }

            if ($request->request->get('titleUpdateId')) {
                $titleUpdate = $titleUpdateRepository->find($request->request->get('titleUpdateId'));
            } else {
                $titleUpdate = null;
            }

            if ('update' === $type) {
                if (!$this->isGranted(Weapon::PERMISSION_WEAPON_EDIT)) {
                    return new JsonResponse(
                        ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                    );
                }

                $weapon = $weaponRepository->find($request->request->get('weaponId'));
            } else {
                if (!$this->isGranted(Weapon::PERMISSION_WEAPON_ADD)) {
                    return new JsonResponse(
                        ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
                    );
                }

                $weapon = new Weapon();
            }

            /** @var User $user */
            $user = $this->getUser();

            $weaponLocale = $weaponLocaleRepository->findOneBy(['weapon' => $weapon, 'locale' => $user->getLocale()]);

            if (!$weaponLocale instanceof WeaponLocale) {
                $weaponLocale = new WeaponLocale();
                $weaponLocale->setWeapon($weapon);
                $weaponLocale->setLocale($user->getLocale());
            }

            $weaponLocale->setName(trim($request->request->get('name')));
            $weaponLocale->setComment(trim($request->request->get('comment')));
            $weaponLocale->setUnlockWeapon(trim($request->request->get('unlockWeapon')));

            $entityManager->persist($weaponLocale);

            if (!($weaponUser = $weaponUserRepository->findOneBy(['user' => $user, 'weapon' => $weapon])) instanceof WeaponUser) {
                $weaponUser = new WeaponUser();
                $weaponUser->setUser($user);
                $weaponUser->setWeapon($weapon);
            }

            $weaponUser->setOwned($request->request->get('owned'));

            $entityManager->persist($weaponUser);

            $weapon->setWeaponManufacturer($weaponManufacturer);
            $weapon->setEvolution($request->request->get('evolution'));
            $weapon->setPrice($request->request->get('price') ?: null);
            $weapon->setDiscountedPrice($request->request->get('discountedPrice') ?: null);
            $weapon->setDiscountedPercentage($request->request->get('discountedPercentage') ?: null);
            $weapon->setTitleUpdate($titleUpdate);
            $weapon->setDamage($request->request->get('damage') ?: null);
            $weapon->setFireRate($request->request->get('fireRate') ?: null);
            $weapon->setAccuracy($request->request->get('accuracy') ?: null);
            $weapon->setRangeWeapon($request->request->get('rangeWeapon') ?: null);
            $weapon->setClipSize($request->request->get('clipSize') ?: null);
            $weapon->setRealLifeWeapon(trim($request->request->get('realLifeWeapon')) ?: null);

            if ($this->isGranted('ROLE_ADMIN')) {
                $weapon->setUrl(trim($request->request->get('url')) ?: null);
            }

            $weapon->setUnlockRank((int) trim($request->request->get('unlockRank')) ?: null);

            $entityManager->persist($weapon);
            $entityManager->flush();

            $linkSynchronizer->syncIds(
                $weaponWeaponRepository->findBy(['weaponTwo' => $weapon]), 'WeaponOne', Weapon::class,
                $request->request->all('weaponOneIds'), fn (Weapon $weaponOne) => new WeaponWeapon()->setWeaponOne($weaponOne)->setWeaponTwo($weapon)
            );
            $linkSynchronizer->syncIds(
                $weaponWeaponClassRepository->findBy(['weapon' => $weapon]), 'WeaponClass', WeaponClass::class,
                $request->request->all('weaponClassIds'), fn (WeaponClass $weaponClass) => new WeaponWeaponClass()->setWeapon($weapon)->setWeaponClass($weaponClass)
            );
            $linkSynchronizer->syncIds(
                $weaponWeaponAcquisitionRepository->findBy(['weapon' => $weapon]), 'WeaponAcquisition',
                WeaponAcquisition::class, $request->request->all('weaponAcquisitionIds'),
                fn (WeaponAcquisition $weaponAcquisition) => new WeaponWeaponAcquisition()->setWeapon($weapon)->setWeaponAcquisition($weaponAcquisition)
            );
            $linkSynchronizer->syncIds(
                $weaponCustomizationRepository->findBy(['weapon' => $weapon]), 'Customization', Customization::class,
                $request->request->all('customizationIds'),
                fn (Customization $customization) => new WeaponCustomization()->setWeapon($weapon)->setCustomization($customization)
            );

            $entityManager->flush();

            if ($request->request->get('owned')) {
                $weaponHelper->releaseLinkedEvolutions($weapon->id);
            }

            $parameters = $weaponHelper->getParameters($weaponHelper->getFilter());

            return new JsonResponse(
                [
                    'filter' => $this->renderView('Weapon/_partial/filter.html.twig', $parameters),
                    'filterTwo' => $this->renderView('Weapon/_partial/filter_two.html.twig', $parameters),
                    'message' => ucfirst(
                        $configurationHelper->getTranslateLocale(
                            'success_weapon_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                        )
                    ),
                    'success' => true,
                    'summary' => $this->renderView('_partial/summary.html.twig', ['entity' => 'weapons', 'summary' => $parameters['summary']]),
                    'template' => $this->renderView('Weapon/_partial/template.html.twig', $parameters),
                    'weapons' => $parameters['weapons'],
                ]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_weapon_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
