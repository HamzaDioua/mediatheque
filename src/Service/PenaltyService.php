<?php

namespace App\Service;

use App\Entity\Loan;
use App\Entity\Penalty;
use App\Enum\CopyStatus;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Exception\LendingException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Perte, dégradation et règlement des pénalités (specs « penalties »).
 * La pénalité de retard, elle, est créée au retour par LoanService.
 */
final class PenaltyService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Exemplaire perdu : LOST, prêt clôturé (sans site de retour : il n'est pas revenu),
     * pénalité égale au prix de remplacement de l'édition.
     *
     * @throws LendingException
     */
    public function declareLost(Loan $loan): Penalty
    {
        return $this->em->wrapInTransaction(function () use ($loan): Penalty {
            $this->em->refresh($loan, LockMode::PESSIMISTIC_WRITE);
            if (null !== $loan->getReturnedAt()) {
                throw new LendingException(LendingException::LOAN_CLOSED);
            }

            $now = \DateTimeImmutable::createFromInterface($this->clock->now());
            $copy = $loan->getCopy();
            $loan->setReturnedAt($now);
            $copy->setStatus(CopyStatus::LOST);

            return $this->createPenalty($loan, $copy->getEdition()->getReplacementPriceCents(), PenaltyReason::LOST, $now);
        });
    }

    /**
     * Exemplaire abîmé : DAMAGED (retiré du prêt), pénalité du montant saisi par le bibliothécaire.
     * Si le prêt est encore ouvert, il est clôturé sur le site où se trouve l'exemplaire.
     *
     * @throws \InvalidArgumentException si le montant n'est pas positif
     */
    public function declareDamaged(Loan $loan, int $amountCents): Penalty
    {
        if ($amountCents <= 0) {
            throw new \InvalidArgumentException('Le montant doit être positif.');
        }

        return $this->em->wrapInTransaction(function () use ($loan, $amountCents): Penalty {
            $this->em->refresh($loan, LockMode::PESSIMISTIC_WRITE);

            $now = \DateTimeImmutable::createFromInterface($this->clock->now());
            $copy = $loan->getCopy();
            if (null === $loan->getReturnedAt()) {
                $loan->setReturnedAt($now)->setReturnSite($copy->getCurrentSite());
            }
            $copy->setStatus(CopyStatus::DAMAGED);

            return $this->createPenalty($loan, $amountCents, PenaltyReason::DAMAGED, $now);
        });
    }

    /**
     * Règlement : une pénalité DUE devient PAID ou WAIVED. Une pénalité déjà réglée ne change plus.
     *
     * @throws \InvalidArgumentException si la cible n'est ni PAID ni WAIVED
     * @throws \DomainException          si la pénalité n'est plus DUE
     */
    public function settle(Penalty $penalty, PenaltyStatus $target): Penalty
    {
        if (PenaltyStatus::DUE === $target) {
            throw new \InvalidArgumentException('Une pénalité se règle (PAID) ou s\'annule (WAIVED).');
        }

        return $this->em->wrapInTransaction(function () use ($penalty, $target): Penalty {
            $this->em->refresh($penalty, LockMode::PESSIMISTIC_WRITE);
            if (PenaltyStatus::DUE !== $penalty->getStatus()) {
                throw new \DomainException('Pénalité déjà réglée.');
            }
            $penalty->setStatus($target);

            return $penalty;
        });
    }

    private function createPenalty(Loan $loan, int $cents, PenaltyReason $reason, \DateTimeImmutable $now): Penalty
    {
        $penalty = (new Penalty())->setMember($loan->getMember())->setLoan($loan)->setAmountCents($cents)
            ->setReason($reason)->setStatus(PenaltyStatus::DUE)->setCreatedAt($now);
        $this->em->persist($penalty);

        return $penalty;
    }
}
