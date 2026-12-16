<?php

declare(strict_types=1);

namespace App\Controller\Promotion;

use App\Entity\Property;
use App\Entity\Vehicle;
use App\Entity\Weapon;
use App\Enum\BackgroundJob;
use App\Service\BackgroundJobResponder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CheckCommandController extends AbstractController
{
    #[Route(path: '/promotion/check-command', name: 'check_command_promotion')]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function checkCommand(BackgroundJobResponder $backgroundJobResponder): JsonResponse
    {
        return $backgroundJobResponder->check(
            BackgroundJob::PROMOTIONS,
            [Property::PERMISSION_PROPERTY_CONFIGURATION, Vehicle::PERMISSION_VEHICLE_CONFIGURATION, Weapon::PERMISSION_WEAPON_CONFIGURATION]
        );
    }
}
