<?php

namespace App\Service;

use App\Entity\Edition;
use App\Entity\Member;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Enum\ReservationStatus;
use App\Exception\LendingException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/** Création, annulation et expiration des réservations (specs « reservations »). */
final class ReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
        private readonly ReservationQueue $queue,
    ) {
    }

    /** @throws LendingException */
    public function create(Member $member, Edition $edition, Site $pickupSite): Reservation
    {
        return $this->em->wrapInTransaction(function () use ($member, $edition, $pickupSite): Reservation {
            // Verrou sur l'adhérent : deux réservations simultanées du même adhérent passent l'une après l'autre.
            $this->em->refresh($member, LockMode::PESSIMISTIC_WRITE);
            $now = \DateTimeImmutable::createFromInterface($this->clock->now());

            if ($member->getSubscriptionEnd()->setTime(23, 59, 59) < $now) {
                throw new LendingException(LendingException::SUBSCRIPTION_EXPIRED);
            }
            if ($this->countOpenLoansOnEdition($member, $edition) > 0) {
                throw new LendingException(LendingException::ALREADY_BORROWED);
            }
            if ($this->countActive($member, $edition) > 0) {
                throw new LendingException(LendingException::RESERVATION_DUPLICATE);
            }
            if ($this->countActive($member, null) >= $member->getPlan()->getMaxReservations()) {
                throw new LendingException(LendingException::RESERVATION_CEILING);
            }

            $reservation = (new Reservation())->setMember($member)->setEdition($edition)->setPickupSite($pickupSite)
                ->setCreatedAt($now)->setStatus(ReservationStatus::WAITING);
            $this->em->persist($reservation);

            return $reservation;
        });
    }

    /**
     * Annule une réservation WAITING ou READY. Si elle était READY, l'exemplaire mis de côté
     * est proposé au suivant (ou redevient AVAILABLE).
     *
     * @throws \DomainException si la réservation n'est plus active
     */
    public function cancel(Reservation $reservation): Reservation
    {
        return $this->em->wrapInTransaction(function () use ($reservation): Reservation {
            $this->em->refresh($reservation, LockMode::PESSIMISTIC_WRITE);
            $status = $reservation->getStatus();
            if (ReservationStatus::WAITING !== $status && ReservationStatus::READY !== $status) {
                throw new \DomainException('Réservation déjà clôturée.');
            }

            $reservation->setStatus(ReservationStatus::CANCELLED);
            if (ReservationStatus::READY === $status && null !== $reservation->getAssignedCopy()) {
                $this->queue->offer($reservation->getAssignedCopy());
            }

            return $reservation;
        });
    }

    /**
     * Fait expirer les réservations READY dont l'échéance de retrait est dépassée
     * et propose chaque exemplaire au suivant. Retourne le nombre de réservations expirées.
     * (Sera appelée par une commande planifiée.)
     */
    public function expireOverdue(): int
    {
        return $this->em->wrapInTransaction(function (): int {
            $now = \DateTimeImmutable::createFromInterface($this->clock->now());
            $overdue = $this->em->createQuery(
                'SELECT r FROM App\Entity\Reservation r WHERE r.status = :s AND r.holdExpiresAt < :now ORDER BY r.holdExpiresAt ASC, r.id ASC'
            )->setParameters(['s' => ReservationStatus::READY->value, 'now' => $now])->getResult();

            foreach ($overdue as $reservation) {
                $reservation->setStatus(ReservationStatus::EXPIRED);
                if (null !== $reservation->getAssignedCopy()) {
                    $this->queue->offer($reservation->getAssignedCopy());
                }
            }

            return count($overdue);
        });
    }

    /** Réservations actives (WAITING ou READY) de l'adhérent, éventuellement sur une seule édition. */
    private function countActive(Member $member, ?Edition $edition): int
    {
        $dql = 'SELECT COUNT(r.id) FROM App\Entity\Reservation r WHERE r.member = :m AND r.status IN (:active)';
        $params = ['m' => $member, 'active' => [ReservationStatus::WAITING->value, ReservationStatus::READY->value]];
        if (null !== $edition) {
            $dql .= ' AND r.edition = :e';
            $params['e'] = $edition;
        }

        return (int) $this->em->createQuery($dql)->setParameters($params)->getSingleScalarResult();
    }

    private function countOpenLoansOnEdition(Member $member, Edition $edition): int
    {
        return (int) $this->em->createQuery(
            'SELECT COUNT(l.id) FROM App\Entity\Loan l JOIN l.copy c WHERE l.member = :m AND c.edition = :e AND l.returnedAt IS NULL'
        )->setParameters(['m' => $member, 'e' => $edition])->getSingleScalarResult();
    }
}
