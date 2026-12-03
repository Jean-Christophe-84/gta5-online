<?php

declare(strict_types=1);

namespace App\Controller\StorageLocation;

use App\Entity\StorageLocation;
use App\Helper\StorageLocationHelper;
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
    #[Route(path: '/storage-location/get', name: 'get_storage-location')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getStorageLocation(
        ReferenceListResponder $referenceListResponder, Request $request, StorageLocationHelper $storageLocationHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $storageLocationHelper,
            [
                'add'    => StorageLocation::PERMISSION_STORAGE_LOCATION_ADD,
                'delete' => StorageLocation::PERMISSION_STORAGE_LOCATION_DELETE,
                'edit'   => StorageLocation::PERMISSION_STORAGE_LOCATION_EDIT
            ],
            $request
        );
    }
}
