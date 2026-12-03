<?php

declare(strict_types=1);

namespace App\Controller\DeliveryMethod;

use App\Entity\DeliveryMethod;
use App\Helper\DeliveryMethodHelper;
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
    #[Route(path: '/delivery-method/get', name: 'get_delivery-method')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function getDeliveryMethod(
        ReferenceListResponder $referenceListResponder, Request $request, DeliveryMethodHelper $deliveryMethodHelper
    ): JsonResponse {
        return $referenceListResponder->get(
            $deliveryMethodHelper,
            [
                'add'    => DeliveryMethod::PERMISSION_DELIVERY_METHOD_ADD,
                'delete' => DeliveryMethod::PERMISSION_DELIVERY_METHOD_DELETE,
                'edit'   => DeliveryMethod::PERMISSION_DELIVERY_METHOD_EDIT
            ],
            $request
        );
    }
}
