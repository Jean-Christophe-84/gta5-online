<?php

declare(strict_types=1);

namespace App\Controller\WeaponManufacturer;

use App\Entity\WeaponManufacturer;
use App\Helper\WeaponManufacturerHelper;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class GetController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/weapon-manufacturer/get', name: 'get_weapon-manufacturer')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getWeaponManufacturer(
        ReferenceListResponder $referenceListResponder, Request $request, WeaponManufacturerHelper $weaponManufacturerHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $weaponManufacturerHelper,
            [
                'add'    => WeaponManufacturer::PERMISSION_WEAPON_MANUFACTURER_ADD,
                'delete' => WeaponManufacturer::PERMISSION_WEAPON_MANUFACTURER_DELETE,
                'edit'   => WeaponManufacturer::PERMISSION_WEAPON_MANUFACTURER_EDIT
            ],
            $request
        );
    }
}
