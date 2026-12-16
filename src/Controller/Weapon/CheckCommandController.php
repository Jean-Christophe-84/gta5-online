<?php

declare(strict_types=1);

namespace App\Controller\Weapon;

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
    #[Route(path: '/weapon/check-command', name: 'check_command_weapon')]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function checkCommand(BackgroundJobResponder $backgroundJobResponder): JsonResponse
    {
        return $backgroundJobResponder->check(BackgroundJob::WEAPONS, [Weapon::PERMISSION_WEAPON_CONFIGURATION]);
    }
}
