<?php

declare(strict_types=1);

namespace App\Controller\Property;

use App\Entity\Property;
use App\Enum\BackgroundJob;
use App\Service\BackgroundJobResponder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class StopCommandController extends AbstractController
{
    #[Route(path: '/property/stop-command', name: 'stop_command_property', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function stopCommand(BackgroundJobResponder $backgroundJobResponder): JsonResponse
    {
        return $backgroundJobResponder->stop(BackgroundJob::PROPERTIES, [Property::PERMISSION_PROPERTY_CONFIGURATION]);
    }
}
