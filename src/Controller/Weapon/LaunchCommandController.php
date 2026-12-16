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

class LaunchCommandController extends AbstractController
{
    #[Route(path: '/weapon/launch-command', name: 'launch_command_weapon', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function launchCommand(BackgroundJobResponder $backgroundJobResponder): JsonResponse
    {
        return $backgroundJobResponder->launch(BackgroundJob::WEAPONS, [Weapon::PERMISSION_WEAPON_CONFIGURATION]);
    }
}
