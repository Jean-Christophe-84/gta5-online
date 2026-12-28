<?php

namespace App\Controller\DeliveryMethod;

use App\Entity\DeliveryMethod;
use App\Entity\DeliveryMethodLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\DeliveryMethodHelper;
use App\Repository\DeliveryMethodRepository;
use App\Service\EntityLocaleResolver;
use App\Service\ErrorResponder;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FormController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/delivery-method/form', name: 'form_delivery-method', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, DeliveryMethodHelper $deliveryMethodHelper, DeliveryMethodRepository $deliveryMethodRepository,
        EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        ReferenceListResponder $referenceListResponder, Request $request,
    ): JsonResponse {
        $type = '' !== $request->request->get('deliveryMethodId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(DeliveryMethod::PERMISSION_DELIVERY_METHOD_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $deliveryMethod = $deliveryMethodRepository->find($request->request->get('deliveryMethodId'));
            } else {
                if (!$this->isGranted(DeliveryMethod::PERMISSION_DELIVERY_METHOD_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $deliveryMethod = new DeliveryMethod();
            }

            $deliveryMethodLocale = $entityLocaleResolver->resolve($deliveryMethod, DeliveryMethodLocale::class);
            $deliveryMethodLocale->setName(trim($request->request->get('name')));

            $entityManager->persist($deliveryMethodLocale);
            $entityManager->persist($deliveryMethod);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $deliveryMethodHelper, 'success_delivery_method_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_delivery_method_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
