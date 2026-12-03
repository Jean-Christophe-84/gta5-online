<?php

declare(strict_types=1);

namespace App\Controller\WeaponAcquisition;

use App\Entity\WeaponAcquisition;
use App\Helper\WeaponAcquisitionHelper;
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
    #[Route(path: '/weapon-acquisition/get', name: 'get_weapon-acquisition')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getWeaponAcquisition(
        ReferenceListResponder $referenceListResponder, Request $request, WeaponAcquisitionHelper $weaponAcquisitionHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $weaponAcquisitionHelper,
            [
                'add'    => WeaponAcquisition::PERMISSION_WEAPON_ACQUISITION_ADD,
                'delete' => WeaponAcquisition::PERMISSION_WEAPON_ACQUISITION_DELETE,
                'edit'   => WeaponAcquisition::PERMISSION_WEAPON_ACQUISITION_EDIT
            ],
            $request
        );
    }
}
