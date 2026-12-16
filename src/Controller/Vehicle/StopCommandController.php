<?php

declare(strict_types=1);

namespace App\Controller\Vehicle;

use App\Entity\Vehicle;
use App\Enum\BackgroundJob;
use App\Service\BackgroundJobResponder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class StopCommandController extends AbstractController
{
    #[Route(path: '/vehicle/stop-command', name: 'stop_command_vehicle', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function stopCommand(BackgroundJobResponder $backgroundJobResponder): JsonResponse
    {
        return $backgroundJobResponder->stop(BackgroundJob::VEHICLES, [Vehicle::PERMISSION_VEHICLE_CONFIGURATION]);
    }
}
