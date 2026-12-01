<?php

namespace App\Exception;

/** Refus d'une opération de prêt (règle métier non respectée). Le code sert aux tests et à l'affichage. */
final class LendingException extends \DomainException
{
    public const CEILING_REACHED = 'plafond atteint';
    public const SUBSCRIPTION_EXPIRED = 'abonnement expiré';
    public const MEMBER_BLOCKED = 'adhérent bloqué';
    public const UNPAID_PENALTIES = 'pénalités impayées';
    public const COPY_UNAVAILABLE = 'exemplaire indisponible';
    public const LOAN_CLOSED = 'prêt déjà clôturé';
    public const LOAN_OVERDUE = 'prêt en retard';
    public const RENEWALS_EXHAUSTED = 'plafond de prolongations atteint';
    public const SOMEONE_WAITING = 'document attendu par un autre adhérent';
    public const RESERVATION_CEILING = 'plafond de réservations atteint';
    public const RESERVATION_DUPLICATE = 'réservation déjà active sur cette édition';
    public const ALREADY_BORROWED = 'édition déjà empruntée par l\'adhérent';

    public function __construct(private readonly string $errorCode)
    {
        parent::__construct($errorCode);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
