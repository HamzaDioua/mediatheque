<?php

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Penalty;
use App\Entity\Site;
use App\Enum\CopyStatus;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Enum\ReservationStatus;
use App\Exception\LendingException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Orchestre prêt, retour et prolongation : transaction + verrou + base de données.
 * Les règles elles-mêmes sont dans LendingPolicy (testable sans base).
 */
final class LoanService
{
    private readonly ReservationQueue $queue;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
        private readonly LendingPolicy $policy,
        ?ReservationQueue $queue = null,
    ) {
        $this->queue = $queue ?? new ReservationQueue($em, $clock);
    }

    /** @throws LendingException */
    public function checkout(Member $member, Copy $copy): Loan
    {
        return $this->em->wrapInTransaction(function () use ($member, $copy): Loan {
            // Verrou pessimiste : si deux bibliothécaires valident le dernier exemplaire en même temps,
            // le second attend la fin de la 1re transaction, relit le statut (ON_LOAN) et est refusé.
            $this->em->refresh($copy, LockMode::PESSIMISTIC_WRITE);

            $now = \DateTimeImmutable::createFromInterface($this->clock->now());
            $readyReservation = $this->findReadyReservationCount($member, $copy) > 0;

            $this->policy->assertCanBorrow(
                $member,
                $copy,
                $this->countOpenLoans($member),
                $this->sumUnpaidPenalties($member),
                $now,
                $readyReservation,
            );

            $loan = (new Loan())->setCopy($copy)->setMember($member)->setCheckoutSite($copy->getCurrentSite())
                ->setLoanedAt($now)->setDueAt($this->policy->dueDate($member, $now));
            $copy->setStatus(CopyStatus::ON_LOAN);
            $this->em->persist($loan);

            if ($readyReservation) {
                $this->em->createQuery(
                    'UPDATE App\Entity\Reservation r SET r.status = :done WHERE r.member = :m AND r.assignedCopy = :c AND r.status = :ready'
                )->setParameters(['done' => ReservationStatus::FULFILLED->value, 'm' => $member, 'c' => $copy, 'ready' => ReservationStatus::READY->value])->execute();
            }

            return $loan;
        });
    }

    /**
     * Retour d'un exemplaire sur un site (pas forcément celui d'origine).
     * Si une réservation attend cette édition, l'exemplaire est mis de côté (ON_HOLD) pour le premier de la file.
     * Retourne la pénalité de retard créée, ou null s'il n'y en a pas.
     *
     * @throws LendingException
     */
    public function giveBack(Loan $loan, Site $returnSite): ?Penalty
    {
        return $this->em->wrapInTransaction(function () use ($loan, $returnSite): ?Penalty {
            $this->em->refresh($loan, LockMode::PESSIMISTIC_WRITE);
            if (null !== $loan->getReturnedAt()) {
                throw new LendingException(LendingException::LOAN_CLOSED);
            }

            $now = \DateTimeImmutable::createFromInterface($this->clock->now());
            $loan->setReturnedAt($now)->setReturnSite($returnSite);

            $copy = $loan->getCopy();
            $copy->setCurrentSite($returnSite);
            if (CopyStatus::ON_LOAN === $copy->getStatus()) {
                // Suivant dans la file -> ON_HOLD + réservation READY ; personne -> AVAILABLE.
                $this->queue->offer($copy);
            }

            $cents = $this->policy->latePenaltyCents($loan, $now);
            if ($cents <= 0) {
                return null;
            }
            $penalty = (new Penalty())->setMember($loan->getMember())->setLoan($loan)->setAmountCents($cents)
                ->setReason(PenaltyReason::LATE)->setStatus(PenaltyStatus::DUE)->setCreatedAt($now);
            $this->em->persist($penalty);

            return $penalty;
        });
    }

    /** @throws LendingException */
    public function renew(Loan $loan): Loan
    {
        return $this->em->wrapInTransaction(function () use ($loan): Loan {
            $this->em->refresh($loan, LockMode::PESSIMISTIC_WRITE);
            $now = \DateTimeImmutable::createFromInterface($this->clock->now());

            $this->policy->assertCanRenew($loan, $this->someoneIsWaiting($loan), $now);

            $loan->setDueAt($this->policy->renewedDueDate($loan))->setRenewalsCount($loan->getRenewalsCount() + 1);

            return $loan;
        });
    }

    private function countOpenLoans(Member $member): int
    {
        return (int) $this->em->createQuery('SELECT COUNT(l.id) FROM App\Entity\Loan l WHERE l.member = :m AND l.returnedAt IS NULL')
            ->setParameter('m', $member)->getSingleScalarResult();
    }

    /** Seules les pénalités DUE comptent dans le seuil de blocage. */
    private function sumUnpaidPenalties(Member $member): int
    {
        return (int) $this->em->createQuery('SELECT COALESCE(SUM(p.amountCents), 0) FROM App\Entity\Penalty p WHERE p.member = :m AND p.status = :s')
            ->setParameters(['m' => $member, 's' => PenaltyStatus::DUE->value])->getSingleScalarResult();
    }

    private function findReadyReservationCount(Member $member, Copy $copy): int
    {
        return (int) $this->em->createQuery('SELECT COUNT(r.id) FROM App\Entity\Reservation r WHERE r.member = :m AND r.assignedCopy = :c AND r.status = :s')
            ->setParameters(['m' => $member, 'c' => $copy, 's' => ReservationStatus::READY->value])->getSingleScalarResult();
    }

    private function someoneIsWaiting(Loan $loan): bool
    {
        return (int) $this->em->createQuery('SELECT COUNT(r.id) FROM App\Entity\Reservation r WHERE r.edition = :e AND r.status = :s')
            ->setParameters(['e' => $loan->getCopy()->getEdition(), 's' => ReservationStatus::WAITING->value])->getSingleScalarResult() > 0;
    }
}
