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

class StopCommandController extends AbstractController
{
    #[Route(path: '/weapon/stop-command', name: 'stop_command_weapon', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function stopCommand(BackgroundJobResponder $backgroundJobResponder): JsonResponse
    {
        return $backgroundJobResponder->stop(BackgroundJob::WEAPONS, [Weapon::PERMISSION_WEAPON_CONFIGURATION]);
    }
}
