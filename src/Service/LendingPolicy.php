<?php

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Enum\CopyStatus;
use App\Exception\LendingException as E;

/**
 * Règles de prêt, SANS base de données : tout ce dont elle a besoin lui est passé en argument
 * (dont l'heure « now »). C'est ce qui la rend testable sans Docker ni MySQL.
 */
final class LendingPolicy
{
    /** Pénalités impayées (DUE) à partir desquelles un adhérent ne peut plus emprunter : 5,00 €. */
    public const BLOCKING_THRESHOLD_CENTS = 500;

    public function assertCanBorrow(
        Member $member,
        Copy $copy,
        int $openLoans,
        int $unpaidPenaltiesCents,
        \DateTimeImmutable $now,
        bool $memberHasReadyReservationOnCopy = false,
    ): void {
        // L'abonnement court jusqu'à la fin du jour d'échéance inclus.
        if ($member->getSubscriptionEnd()->setTime(23, 59, 59) < $now) {
            throw new E(E::SUBSCRIPTION_EXPIRED);
        }
        if (null !== $member->getBlockedUntil() && $member->getBlockedUntil() > $now) {
            throw new E(E::MEMBER_BLOCKED);
        }
        if ($unpaidPenaltiesCents >= self::BLOCKING_THRESHOLD_CENTS) {
            throw new E(E::UNPAID_PENALTIES);
        }
        if ($openLoans >= $member->getPlan()->getMaxLoans()) {
            throw new E(E::CEILING_REACHED);
        }
        $available = CopyStatus::AVAILABLE === $copy->getStatus()
            || (CopyStatus::ON_HOLD === $copy->getStatus() && $memberHasReadyReservationOnCopy);
        if (!$available) {
            throw new E(E::COPY_UNAVAILABLE);
        }
    }

    public function dueDate(Member $member, \DateTimeImmutable $loanedAt): \DateTimeImmutable
    {
        return $loanedAt->modify(sprintf('+%d days', $member->getPlan()->getLoanDays()));
    }

    public function assertCanRenew(Loan $loan, bool $someoneIsWaiting, \DateTimeImmutable $now): void
    {
        if (null !== $loan->getReturnedAt()) {
            throw new E(E::LOAN_CLOSED);
        }
        if ($loan->getDueAt() < $now) {
            throw new E(E::LOAN_OVERDUE);
        }
        if ($loan->getRenewalsCount() >= $loan->getMember()->getPlan()->getMaxRenewals()) {
            throw new E(E::RENEWALS_EXHAUSTED);
        }
        if ($someoneIsWaiting) {
            throw new E(E::SOMEONE_WAITING);
        }
    }

    public function renewedDueDate(Loan $loan): \DateTimeImmutable
    {
        return $loan->getDueAt()->modify(sprintf('+%d days', $loan->getMember()->getPlan()->getRenewalDays()));
    }

    /** Jours de retard en jours calendaires : rendu le jour de l'échéance = 0, quelle que soit l'heure. */
    public function daysLate(Loan $loan, \DateTimeImmutable $returnedAt): int
    {
        $due = $loan->getDueAt()->setTime(0, 0);
        $returned = $returnedAt->setTime(0, 0);

        return $returned > $due ? (int) $due->diff($returned)->days : 0;
    }

    /** Pénalité de retard en centimes : jours × tarif de la formule, plafonnée au prix de remplacement. */
    public function latePenaltyCents(Loan $loan, \DateTimeImmutable $returnedAt): int
    {
        $amount = $this->daysLate($loan, $returnedAt) * $loan->getMember()->getPlan()->getDailyPenaltyCents();

        return min($amount, $loan->getCopy()->getEdition()->getReplacementPriceCents());
    }
}
