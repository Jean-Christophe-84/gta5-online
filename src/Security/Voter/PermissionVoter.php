<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\User;
use App\Repository\PermissionRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Contracts\Service\ResetInterface;

class PermissionVoter implements ResetInterface, VoterInterface
{
    /** @var array<int, array<string, bool>> */
    private array $grantedByGroup = [];

    public function __construct(private readonly PermissionRepository $permissionRepository)
    {
    }

    public function reset(): void
    {
        $this->grantedByGroup = [];
    }

    /**
     * @throws DoctrineDBALException
     */
    public function vote(TokenInterface $token, $subject, array $attributes, ?Vote $vote = null): int
    {
        $attribute = $attributes[0] ?? null;

        if (!is_string($attribute)) {
            return self::ACCESS_ABSTAIN;
        }

        $user = $token->getUser();
        $granted = $this->getGranted($user instanceof User ? $user->getGroupGta()->id : 0);

        if (!array_key_exists($attribute, $granted)) {
            return self::ACCESS_ABSTAIN;
        }

        return $granted[$attribute] ? self::ACCESS_GRANTED : self::ACCESS_DENIED;
    }

    /**
     * @return array<string, bool>
     *
     * @throws DoctrineDBALException
     */
    private function getGranted(int $groupGtaId): array
    {
        return $this->grantedByGroup[$groupGtaId] ??= $this->permissionRepository->findGrantedByAttribute($groupGtaId);
    }
}
