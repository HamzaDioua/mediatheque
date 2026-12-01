<?php

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Reservation;
use App\Enum\CopyStatus;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Règle unique de la file d'attente : « un exemplaire se libère, à qui va-t-il ? ».
 * Utilisée au retour, à l'expiration d'une mise de côté et à l'annulation.
 */
final class ReservationQueue
{
    /** Durée de mise de côté, en jours (docs/DECISIONS.md, décision n° 3). */
    public const HOLD_DAYS = 5;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Propose l'exemplaire au premier réservant WAITING de son édition (ordre de création).
     * Il passe alors ON_HOLD et la réservation READY ; sans personne en attente, il redevient AVAILABLE.
     * À appeler dans une transaction (le flush est fait par l'appelant).
     */
    public function offer(Copy $copy): ?Reservation
    {
        $next = $this->em->createQuery(
            'SELECT r FROM App\Entity\Reservation r WHERE r.edition = :e AND r.status = :s ORDER BY r.createdAt ASC, r.id ASC'
        )->setParameters(['e' => $copy->getEdition(), 's' => ReservationStatus::WAITING->value])
            ->setMaxResults(1)->getOneOrNullResult();

        if (null === $next) {
            $copy->setStatus(CopyStatus::AVAILABLE);

            return null;
        }

        $now = \DateTimeImmutable::createFromInterface($this->clock->now());
        $next->setStatus(ReservationStatus::READY)->setAssignedCopy($copy)->setReadyAt($now)
            ->setHoldExpiresAt($now->modify(sprintf('+%d days', self::HOLD_DAYS)));
        $copy->setStatus(CopyStatus::ON_HOLD);

        return $next;
    }
}
