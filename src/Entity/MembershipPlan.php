<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'membership_plan')]
class MembershipPlan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60)]
    private string $name;

    #[ORM\Column(type: Types::INTEGER)]
    private int $maxLoans = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $loanDays = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $maxRenewals = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $renewalDays = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $maxReservations = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $dailyPenaltyCents = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $annualFeeCents = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getMaxLoans(): int
    {
        return $this->maxLoans;
    }

    public function setMaxLoans(int $maxLoans): static
    {
        $this->maxLoans = $maxLoans;

        return $this;
    }

    public function getLoanDays(): int
    {
        return $this->loanDays;
    }

    public function setLoanDays(int $loanDays): static
    {
        $this->loanDays = $loanDays;

        return $this;
    }

    public function getMaxRenewals(): int
    {
        return $this->maxRenewals;
    }

    public function setMaxRenewals(int $maxRenewals): static
    {
        $this->maxRenewals = $maxRenewals;

        return $this;
    }

    public function getRenewalDays(): int
    {
        return $this->renewalDays;
    }

    public function setRenewalDays(int $renewalDays): static
    {
        $this->renewalDays = $renewalDays;

        return $this;
    }

    public function getMaxReservations(): int
    {
        return $this->maxReservations;
    }

    public function setMaxReservations(int $maxReservations): static
    {
        $this->maxReservations = $maxReservations;

        return $this;
    }

    public function getDailyPenaltyCents(): int
    {
        return $this->dailyPenaltyCents;
    }

    public function setDailyPenaltyCents(int $dailyPenaltyCents): static
    {
        $this->dailyPenaltyCents = $dailyPenaltyCents;

        return $this;
    }

    public function getAnnualFeeCents(): int
    {
        return $this->annualFeeCents;
    }

    public function setAnnualFeeCents(int $annualFeeCents): static
    {
        $this->annualFeeCents = $annualFeeCents;

        return $this;
    }
}
