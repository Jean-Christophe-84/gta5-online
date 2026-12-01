<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;

readonly class LinkSynchronizer
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param string $targetName « VehicleClass » pour getVehicleClass()
     */
    public function sync(array $links, string $targetName, array $targets, callable $create): void
    {
        $linksByTargetId = [];

        foreach ($links as $link) {
            $linksByTargetId[$link->{'get' . $targetName}()->id] = $link;
        }

        $position = 1;

        foreach ($targets as $target) {
            $link = $linksByTargetId[$target->id] ?? $create($target);
            unset($linksByTargetId[$target->id]);

            $link->setPosition($position++);

            $this->entityManager->persist($link);
        }

        foreach ($linksByTargetId as $linkToRemove) {
            $this->entityManager->remove($linkToRemove);
        }
    }

    public function syncIds(array $links, string $targetName, string $targetClass, array $ids, callable $create): void
    {
        $repository = $this->entityManager->getRepository($targetClass);

        $this->sync($links, $targetName, array_filter(array_map(fn($id) => $repository->find($id), $ids)), $create);
    }
}
