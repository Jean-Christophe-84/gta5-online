<?php

namespace App\Controller\GroupGta;

use App\Entity\GroupGta;
use App\Entity\GroupGtaLocale;
use App\Helper\ConfigurationHelper;
use App\Helper\GroupGtaHelper;
use App\Repository\GroupGtaRepository;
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
    #[Route(path: '/group-gta/form', name: 'form_group-gta', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function edit(
        ConfigurationHelper $configurationHelper, EntityLocaleResolver $entityLocaleResolver, EntityManagerInterface $entityManager,
        ErrorResponder $errorResponder, GroupGtaHelper $groupGtaHelper, GroupGtaRepository $groupGtaRepository,
        ReferenceListResponder $referenceListResponder, Request $request,
    ): JsonResponse {
        $type = '' !== $request->request->get('groupGtaId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage(
            $request, [
                'name' => 'please_enter_the_name',
                'description' => 'please_enter_the_description',
            ]
        )) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        try {
            if ('update' === $type) {
                $groupGta = $groupGtaRepository->find($request->request->get('groupGtaId'));
            } else {
                $groupGta = new GroupGta();
            }

            if ($request->request->get('default')) {
                foreach ($groupGtaRepository->findBy(['default' => true]) as $defaultGroupGta) {
                    $defaultGroupGta->setDefault(false);
                }

                $groupGta->setDefault(true);
            } elseif ($groupGta->getDefault()) {
                return new JsonResponse(['message' => ucfirst($configurationHelper->getTranslateLocale('a_default_group_is_required')), 'success' => false]);
            }

            $groupGtaLocale = $entityLocaleResolver->resolve($groupGta, GroupGtaLocale::class);

            $groupGtaLocale->setName(trim($request->request->get('name')));
            $groupGtaLocale->setDescription(trim($request->request->get('description')));

            $entityManager->wrapInTransaction(function () use ($entityManager, $groupGta, $groupGtaHelper, $groupGtaLocale, $request): void {
                $entityManager->persist($groupGtaLocale);
                $entityManager->persist($groupGta);
                $entityManager->flush();

                if ($request->request->has('permissionIds')) {
                    $groupGtaHelper->savePermissions($groupGta->id, array_values(array_filter(array_map(intval(...), $request->request->all('permissionIds')))));
                }
            });

            return $referenceListResponder->saved(
                $groupGtaHelper, 'success_group_gta_form', ['name' => trim($request->request->get('name')), 'type' => $type]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_group_gta_form', ['name' => trim($request->request->get('name')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
