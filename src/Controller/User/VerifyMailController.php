<?php

namespace App\Controller\User;

use App\Helper\ConfigurationHelper;
use App\Helper\UserHelper;
use App\Repository\UserRepository;
use App\Service\AfterResponse;
use App\Service\ErrorResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

class VerifyMailController extends AbstractController
{
    #[Route(path: '/user/verify-mail/{userId}/{code}', name: 'verify_mail_user', requirements: ['userId' => '\d+', 'code' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function index(int $userId, string $code): Response
    {
        return $this->render('User/verify_mail.html.twig', ['code' => $code, 'userId' => $userId]);
    }

    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/user/verify-mail', name: 'check_verify_mail_user', methods: ['POST'])]
    public function verify(
        ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder, Request $request,
        Security $security, UserHelper $userHelper, UserRepository $userRepository,
    ): JsonResponse {
        try {
            $user = $userRepository->find((int) $request->request->get('userId'));

            if (!$user || !$user->getActive() || $user->getVerifyMail() || !$userHelper->checkCode($user, (string) $request->request->get('code'))) {
                return new JsonResponse(
                    ['message' => ucfirst($configurationHelper->getTranslateLocale('this_link_is_invalid_or_has_expired')), 'resend' => true, 'success' => false]
                );
            }

            $userHelper->invalidateCode($user);
            $user->setVerifyMail(true);

            $entityManager->flush();

            $security->login($user, 'form_login', 'main');

            return new JsonResponse(['redirect' => $this->generateUrl('homepage'), 'success' => true]);
        } catch (\Exception $exception) {
            return $errorResponder->json($exception, ucfirst($configurationHelper->getTranslateLocale('an_error_occurred_while_verifying_the_mail')));
        }
    }

    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/user/verify-mail/resend', name: 'resend_verify_mail_user', methods: ['POST'])]
    public function resend(
        AfterResponse $afterResponse, ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, ErrorResponder $errorResponder,
        RateLimiterFactoryInterface $accountMailLimiter, Request $request, UserHelper $userHelper, UserRepository $userRepository,
    ): JsonResponse {
        if (!$accountMailLimiter->create($request->getClientIp())->consume()->isAccepted()) {
            return new JsonResponse(['message' => ucfirst($configurationHelper->getTranslateLocale('too_many_requests_please_try_again_later')), 'success' => false]);
        }

        try {
            $userId = (int) $request->request->get('userId');

            $afterResponse->add(function () use ($userHelper, $userId, $userRepository) {
                $user = $userRepository->find($userId);

                if ($user && $user->getActive() && !$user->getVerifyMail()) {
                    $userHelper->sendLink($user, UserHelper::VERIFY_MAIL);
                }
            });

            return new JsonResponse(['message' => ucfirst($configurationHelper->getTranslateLocale('a_new_link_has_been_sent_to_you_by_mail')), 'success' => true]);
        } catch (\Exception $exception) {
            return $errorResponder->json($exception, ucfirst($configurationHelper->getTranslateLocale('an_error_occurred_while_sending_the_mail')));
        }
    }
}
