<?php

namespace App\Helper;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

readonly class UserHelper
{
    public const string ANONYMIZED_DOMAIN = 'anonymized.invalid';
    public const string INACTIVITY_LIMIT = '3 years';
    public const string INACTIVITY_WARNING = '30 days';
    public const int MAX_ATTEMPTS = 3;
    public const int MAX_FIELD_LENGTH = 255;
    public const int PASSWORD_MIN_LENGTH = 12;
    public const int PERSONAL_DATA_MIN_LENGTH = 3;
    public const string RESET_PASSWORD = 'reset_password';
    public const string UNVERIFIED_LIMIT = '30 days';
    public const string VERIFY_MAIL = 'verify_mail';

    public const array USER_TABLES = [
        'bounty_target_user', 'heist_casino', 'heist_cayo_perico', 'heist_kortz_center_heist_kortz_center_secondary_loot', 'heist_kortz_center',
        'login_success', 'property_user', 'vehicle_user', 'weapon_user',
    ];

    public const array LINKS = [
        self::RESET_PASSWORD => [1, 'reset_password_user', 'Email/reset_password.html.twig', 'reset_password_mail_subject'],
        self::VERIFY_MAIL => [48, 'verify_mail_user', 'Email/verify_mail.html.twig', 'verify_mail_mail_subject'],
    ];

    public function __construct(
        private ConfigurationHelper $configurationHelper, private EntityManagerInterface $entityManager, private MailerInterface $mailer,
        private ParameterBagInterface $parameterBag, private RateLimiterFactoryInterface $accountMailRecipientLimiter,
        private RequestStack $requestStack, private UrlGeneratorInterface $urlGenerator, private UserRepository $userRepository,
    ) {
    }

    /**
     * @throws DoctrineDBALException
     */
    public function anonymize(User $user): void
    {
        $this->userRepository->anonymize($user, self::USER_TABLES, self::ANONYMIZED_DOMAIN);

        $this->entityManager->refresh($user);
    }

    public function checkCode(User $user, string $code): bool
    {
        if ('' === $user->getVerifyCode() || !$user->getVerifyCodeExpiresAt() instanceof \DateTime || $user->getVerifyCodeExpiresAt() < new \DateTime()) {
            return false;
        }

        if (hash_equals($user->getVerifyCode(), hash('sha256', $code))) {
            return true;
        }

        $user->setVerifyAttempts($user->getVerifyAttempts() + 1);

        if ($user->getVerifyAttempts() >= self::MAX_ATTEMPTS) {
            $this->invalidateCode($user);
        }

        $this->entityManager->flush();

        return false;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws DoctrineDBALException
     */
    public function countUsers(array $filter): int
    {
        return $this->userRepository->countList($filter, $this->getLocaleId());
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(bool $defaultFilter = false): array
    {
        if ($defaultFilter || !$filter = $this->requestStack->getSession()->get('user')) {
            return [
                'groupGtaId' => 0,
                'active' => null,
                'role' => '0',
                'search' => '',
                'page' => 1,
                'order' => ['user-firstname' => 'ASC', 'user-lastname' => 'ASC'],
            ];
        }

        return $this->keepPageInRange($filter);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function getFilterActives(array $filter): array
    {
        return $this->userRepository->findFilterActives($filter, $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|int
     *
     * @throws DoctrineDBALException
     */
    public function getFilterGroupGtaIds(array $filter): array|int
    {
        return $this->userRepository->findFilterGroupGtaIds($filter, $this->getLocaleId());
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>|int
     *
     * @throws DoctrineDBALException
     */
    public function getFilterRoles(array $filter): array|int
    {
        return $this->userRepository->findFilterRoles($filter, $this->getLocaleId());
    }

    /**
     * @throws DoctrineDBALException
     */
    /**
     * @return list<User>
     *
     * @throws DoctrineDBALException
     */
    public function getInactiveUsersToAnonymize(): array
    {
        return $this->userRepository->findInactiveToAnonymize(
            $this->getDate(self::INACTIVITY_LIMIT), $this->getDate(self::INACTIVITY_WARNING), self::ANONYMIZED_DOMAIN
        );
    }

    /**
     * @return list<User>
     *
     * @throws DoctrineDBALException
     */
    public function getInactiveUsersToWarn(): array
    {
        $limit = new \DateTime('- '.self::INACTIVITY_LIMIT)->modify('+ '.self::INACTIVITY_WARNING)->format('Y-m-d H:i:s');

        return $this->userRepository->findInactiveToWarn($limit, self::ANONYMIZED_DOMAIN);
    }

    public function getPasswordMessage(string $password, string $lastname, string $firstname, string $username, string $mail): ?string
    {
        if (mb_strlen($password) > self::MAX_FIELD_LENGTH) {
            return ucfirst($this->configurationHelper->getTranslateLocale('the_fields_cannot_exceed_characters', ['count' => self::MAX_FIELD_LENGTH]));
        }

        if (
            mb_strlen($password) < self::PASSWORD_MIN_LENGTH || !preg_match('/\p{Lu}/u', $password) || !preg_match('/\p{Ll}/u', $password)
            || !preg_match('/\p{Nd}/u', $password) || !preg_match('/[^\p{L}\p{N}\s]/u', $password)
        ) {
            return ucfirst($this->configurationHelper->getTranslateLocale('the_password_must_contain_at_least', ['count' => self::PASSWORD_MIN_LENGTH]));
        }

        $normalize = fn (string $text): string => (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);
        $password = $normalize($password);

        foreach ([$lastname, $firstname, $username, explode('@', $mail)[0]] as $personalData) {
            foreach (preg_split('/[^a-z0-9]+/', $normalize($personalData), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                if (strlen($word) >= self::PERSONAL_DATA_MIN_LENGTH && str_contains($password, $word)) {
                    return ucfirst($this->configurationHelper->getTranslateLocale('the_password_must_not_contain_your_personal_information'));
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    public function getPersonalDatas(User $user): array
    {
        $datas = $this->userRepository->findPersonalDatas($user, self::USER_TABLES);

        $datas['account']['roles'] = json_decode($datas['account']['roles'], true);

        return $datas;
    }

    /**
     * @param list<string>|string|null $object
     */
    public function getRole(array|string|null $object): string
    {
        if (is_string($object)) {
            $object = json_decode($object, true);
        }

        if (!is_array($object) || [] === $object) {
            return '';
        }

        $roles = array_map(
            fn (mixed $role): string => '<span>'.htmlspecialchars((string) $role, ENT_QUOTES).'</span>',
            array_values($object)
        );

        return implode('<br/>', $roles);
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return ['ROLE_ADMIN', 'ROLE_USER'];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function getTotalNames(bool $defaultFilter = false): string
    {
        return $this->configurationHelper->formatNumber($this->countUsers($this->getFilter($defaultFilter)));
    }

    /**
     * @throws DoctrineDBALException
     */
    /**
     * @return list<User>
     *
     * @throws DoctrineDBALException
     */
    public function getUnverifiedUsers(): array
    {
        return $this->userRepository->findUnverified($this->getDate(self::UNVERIFIED_LIMIT), self::ANONYMIZED_DOMAIN);
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getUser(int $userId): array|false
    {
        return $this->userRepository->findOneRow($userId);
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<array<string, mixed>>
     *
     * @throws DoctrineDBALException
     */
    public function getUsers(array $filter): array
    {
        return $this->userRepository->findList($filter, $this->getLocaleId(), $this->configurationHelper->getPerPage());
    }

    /**
     * @throws DoctrineDBALException
     */
    public function isLastAdmin(User $user): bool
    {
        if (!in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return false;
        }

        return !$this->userRepository->countOtherActiveAdmins($user->id);
    }

    public function invalidateCode(User $user): void
    {
        $user->setVerifyCode('');
        $user->setVerifyCodeExpiresAt(null);
        $user->setVerifyAttempts(0);
    }

    /**
     * @throws DoctrineDBALException|TransportExceptionInterface
     */
    public function sendAccountAlreadyExists(User $user): void
    {
        if (!$this->accountMailRecipientLimiter->create((string) $user->id)->consume()->isAccepted()) {
            return;
        }

        $this->sendMail($user, 'Email/account_already_exists.html.twig', 'account_already_exists_mail_subject', ['url' => $this->getSiteUrl('login')]);
    }

    /**
     * @throws DoctrineDBALException|TransportExceptionInterface
     */
    public function sendLink(User $user, string $type): void
    {
        if (!$this->accountMailRecipientLimiter->create((string) $user->id)->consume()->isAccepted()) {
            return;
        }

        [$hours, $route, $template, $subject] = self::LINKS[$type];

        $code = bin2hex(random_bytes(32));

        $user->setVerifyCode(hash('sha256', $code));
        $user->setVerifyCodeExpiresAt(new \DateTime('+'.$hours.' hours'));
        $user->setVerifyAttempts(0);

        $this->entityManager->flush();

        $this->sendMail($user, $template, $subject, ['hours' => $hours, 'url' => $this->getSiteUrl($route, ['userId' => $user->id, 'code' => $code])]);
    }

    /**
     * @throws DoctrineDBALException|TransportExceptionInterface
     */
    public function sendInactivityWarning(User $user): void
    {
        $this->sendMail($user, 'Email/inactive_account.html.twig', 'your_inactive_account_will_be_deleted', ['url' => $this->getSiteUrl('login')]);

        $user->setInactivityWarnedAt(new \DateTime());
        $this->entityManager->flush();
    }

    /**
     * @throws DoctrineDBALException|TransportExceptionInterface
     */
    public function sendPasswordChanged(User $user): void
    {
        $this->sendMail($user, 'Email/password_changed.html.twig', 'password_changed_mail_subject', ['url' => $this->getSiteUrl('login')]);
    }

    /**
     * @throws DoctrineDBALException
     */
    public function updateActive(int $userId, bool $active): void
    {
        $this->userRepository->updateActive($userId, $active, $this->configurationHelper->getUser()->id);
    }

    /**
     * @throws \DateMalformedStringException
     */
    private function getDate(string $duration): string
    {
        return new \DateTime('- '.$duration)->format('Y-m-d H:i:s');
    }

    private function getLocaleId(): int
    {
        return $this->configurationHelper->getUser()->getLocale()->id;
    }

    /**
     * @param array<int|string, mixed> $parameters
     */
    private function getSiteUrl(string $route, array $parameters = []): string
    {
        return rtrim($this->parameterBag->get('url_site'), '/').$this->urlGenerator->generate($route, $parameters);
    }

    /**
     * @param array<string, mixed> $mailContext
     *
     * @throws DoctrineDBALException|TransportExceptionInterface
     */
    private function sendMail(User $user, string $template, string $subject, array $mailContext): void
    {
        $locale = $user->getLocale()->getCode();
        $from = $this->configurationHelper->getTranslateLocale('no_reply_mail_local_part', [], $locale).'@'.$this->parameterBag->get('mailer_domain');

        $this->mailer->send(
            new TemplatedEmail()
                ->from(new Address($from, 'Los Santos Games'))
                ->to(new Address($user->getMail(), $user->getUsername()))
                ->subject($this->configurationHelper->mbUcfirst($this->configurationHelper->getTranslateLocale($subject, [], $locale)))
                ->htmlTemplate($template)
                ->context([...$mailContext, 'locale' => $locale, 'username' => $user->getUsername()])
        );
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     *
     * @throws DoctrineDBALException
     */
    private function keepPageInRange(array $filter): array
    {
        if ($filter['page'] > 1 && $this->countUsers($filter) <= ($filter['page'] - 1) * $this->configurationHelper->getPerPage()) {
            $filter['page'] = 1;

            $this->requestStack->getSession()->set('user', $filter);
        }

        return $filter;
    }
}
