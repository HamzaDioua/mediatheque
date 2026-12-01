<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'loan')]
#[ORM\Index(name: 'idx_loan_copy_returned', columns: ['copy_id', 'returned_at'])]
#[ORM\Index(name: 'idx_loan_member_returned', columns: ['member_id', 'returned_at'])]
class Loan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $loanedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dueAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $returnedAt = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $renewalsCount = 0;

    #[ORM\ManyToOne(targetEntity: Copy::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Copy $copy;

    #[ORM\ManyToOne(targetEntity: Member::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Member $member;

    #[ORM\ManyToOne(targetEntity: Site::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Site $checkoutSite;

    #[ORM\ManyToOne(targetEntity: Site::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Site $returnSite = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return 'Prêt #'.$this->id;
    }

    public function getLoanedAt(): \DateTimeImmutable
    {
        return $this->loanedAt;
    }

    public function setLoanedAt(\DateTimeImmutable $loanedAt): static
    {
        $this->loanedAt = $loanedAt;

        return $this;
    }

    public function getDueAt(): \DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function setDueAt(\DateTimeImmutable $dueAt): static
    {
        $this->dueAt = $dueAt;

        return $this;
    }

    public function getReturnedAt(): ?\DateTimeImmutable
    {
        return $this->returnedAt;
    }

    public function setReturnedAt(?\DateTimeImmutable $returnedAt): static
    {
        $this->returnedAt = $returnedAt;

        return $this;
    }

    public function getRenewalsCount(): int
    {
        return $this->renewalsCount;
    }

    public function setRenewalsCount(int $renewalsCount): static
    {
        $this->renewalsCount = $renewalsCount;

        return $this;
    }

    public function getCopy(): Copy
    {
        return $this->copy;
    }

    public function setCopy(Copy $copy): static
    {
        $this->copy = $copy;

        return $this;
    }

    public function getMember(): Member
    {
        return $this->member;
    }

    public function setMember(Member $member): static
    {
        $this->member = $member;

        return $this;
    }

    public function getCheckoutSite(): Site
    {
        return $this->checkoutSite;
    }

    public function setCheckoutSite(Site $checkoutSite): static
    {
        $this->checkoutSite = $checkoutSite;

        return $this;
    }

    public function getReturnSite(): ?Site
    {
        return $this->returnSite;
    }

    public function setReturnSite(?Site $returnSite): static
    {
        $this->returnSite = $returnSite;

        return $this;
    }
}
