<?php

declare(strict_types=1);

namespace App\Controller\DeliveryMethod;

use App\Entity\DeliveryMethod;
use App\Helper\DeliveryMethodHelper;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class IndexController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/delivery-methods', name: 'delivery-methods')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function index(ReferenceListResponder $referenceListResponder, DeliveryMethodHelper $deliveryMethodHelper): Response
    {
        return $referenceListResponder->index($deliveryMethodHelper, DeliveryMethod::PERMISSION_DELIVERY_METHOD_VIEW);
    }
}
