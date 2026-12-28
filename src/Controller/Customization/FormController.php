<?php

namespace App\Controller\Customization;

use App\Entity\Customization;
use App\Entity\CustomizationLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\CustomizationHelper;
use App\Repository\CustomizationRepository;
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
    #[Route(path: '/customization/form', name: 'form_customization', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function form(
        ConfigurationHelper $configurationHelper, CustomizationHelper $customizationHelper, CustomizationRepository $customizationRepository,
        EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        ReferenceListResponder $referenceListResponder, Request $request,
    ): JsonResponse {
        $type = '' !== $request->request->get('customizationId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage($request, ['name' => 'please_enter_the_name'])) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                if (!$this->isGranted(Customization::PERMISSION_CUSTOMIZATION_EDIT)) {
                    return $referenceListResponder->forbidden();
                }

                $customization = $customizationRepository->find($request->request->get('customizationId'));
            } else {
                if (!$this->isGranted(Customization::PERMISSION_CUSTOMIZATION_ADD)) {
                    return $referenceListResponder->forbidden();
                }

                $customization = new Customization();
            }

            $customizationLocale = $entityLocaleResolver->resolve($customization, CustomizationLocale::class);
            $customizationLocale->setName(trim($request->request->get('name')));

            $entityManager->persist($customizationLocale);
            $entityManager->persist($customization);
            $entityManager->flush();

            return $referenceListResponder->saved(
                $customizationHelper, 'success_customization_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_customization_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
