<?php

namespace App\Controller\User;

use App\Entity\User;
use App\Helper\ConfigurationHelper;
use App\Helper\UserHelper;
use App\Repository\GroupGtaRepository;
use App\Repository\LocaleRepository;
use App\Repository\UserRepository;
use App\Service\ErrorResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FormController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/user/form', name: 'form_user', methods: ['POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function form(
        ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        GroupGtaRepository $groupGtaRepository, LocaleRepository $localeRepository, Request $request, UserHelper $userHelper,
        UserPasswordHasherInterface $userPasswordHasher, UserRepository $userRepository,
    ): Response {
        $type = '' !== $request->request->get('userId') ? 'update' : 'add';

        if ($message = $configurationHelper->getMissingFieldMessage(
            $request, [
                'lastname' => 'please_enter_the_last_name',
                'firstname' => 'please_enter_the_first_name',
                'mail' => 'please_enter_the_mail',
                'username' => 'please_enter_the_username',
                'groupGtaId' => 'please_select_the_group',
            ]
        )) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        $password = (string) $request->request->get('password');

        if ('add' === $type && '' === $password) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('please_enter_the_password')), 'success' => false]
            );
        }

        if ('' !== $password && $message = $userHelper->getPasswordMessage(
            $password, trim((string) $request->request->get('lastname')), trim((string) $request->request->get('firstname')),
            trim((string) $request->request->get('username')), trim((string) $request->request->get('mail'))
        )) {
            return new JsonResponse(['message' => $message, 'success' => false]);
        }

        if (!in_array($request->request->get('role'), $userHelper->getRoles(), true)) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('please_select_the_role')), 'success' => false]
            );
        }

        try {
            if ('update' === $type) {
                $user = $userRepository->find($request->request->get('userId'));
            } else {
                $user = new User();
            }

            $user->setGroupGta($groupGtaRepository->find($request->request->get('groupGtaId')));
            $user->setLastname(trim($request->request->get('lastname')));
            $user->setFirstname(trim($request->request->get('firstname')));
            $user->setMail(trim($request->request->get('mail')));

            if ('' !== $password) {
                $user->setPassword($userPasswordHasher->hashPassword($user, $password));
            }

            $user->setUsername(trim($request->request->get('username')));
            $user->setActive($request->request->get('active'));
            $user->setRoles([$request->request->get('role')]);
            $user->setPersonalDatas(true);

            if ('add' === $type) {
                $user->setLocale(
                    $localeRepository->findOneBy(['code' => $configurationHelper->getDefaultLocale()])
                    ?? $localeRepository->findOneBy(['default' => true])
                );
                $user->setVerifyMail(false);
                $user->setVerifyCode('');
            }

            $entityManager->persist($user);
            $entityManager->flush();

            if ('add' === $type) {
                $userHelper->sendLink($user, UserHelper::VERIFY_MAIL);
            } elseif ('' !== $password) {
                $userHelper->sendPasswordChanged($user);
            }

            $filter = $userHelper->getFilter();

            return new JsonResponse(
                [
                    'filter' => $this->renderView(
                        'User/_partial/filter.html.twig',
                        [
                            'filter' => $filter,
                            'filterActives' => $userHelper->getFilterActives($filter),
                            'filterGroupGtaIds' => $userHelper->getFilterGroupGtaIds($filter),
                            'filterRoles' => $userHelper->getFilterRoles($filter),
                        ]
                    ),
                    'message' => ucfirst(
                        $configurationHelper->getTranslateLocale(
                            'success_user_form', ['name' => trim($request->request->get('firstname')).' '.trim($request->request->get('lastname')), 'type' => $type]
                        )
                    ),
                    'success' => true,
                    'template' => $this->renderView(
                        'User/_partial/template.html.twig',
                        [
                            'filter' => $filter,
                            'filterActives' => $userHelper->getFilterActives($filter),
                            'filterGroupGtaIds' => $userHelper->getFilterGroupGtaIds($filter),
                            'filterRoles' => $userHelper->getFilterRoles($filter),
                            'totalNames' => $userHelper->getTotalNames(),
                            'users' => $userHelper->getUsers($filter),
                        ]
                    ),
                    'users' => $userHelper->getUsers($filter),
                ]
            );
        } catch (\Exception $exception) {
            $message = ucfirst(
                $configurationHelper->getTranslateLocale(
                    'error_user_form', ['name' => trim($request->request->get('firstname')).' '.trim($request->request->get('lastname')), 'type' => $type]
                )
            );

            return $errorResponder->json($exception, $message);
        }
    }
}
