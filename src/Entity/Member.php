<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'library_member')]
class Member
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $memberNumber;

    #[ORM\Column(length: 100)]
    private string $firstName;

    #[ORM\Column(length: 100)]
    private string $lastName;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $subscriptionStart;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $subscriptionEnd;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $blockedUntil = null;

    #[ORM\OneToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: MembershipPlan::class)]
    #[ORM\JoinColumn(nullable: false)]
    private MembershipPlan $plan;

    #[ORM\ManyToOne(targetEntity: Site::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Site $homeSite;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return trim(($this->firstName ?? '').' '.($this->lastName ?? '').' ('.($this->memberNumber ?? '').')');
    }

    public function getMemberNumber(): string
    {
        return $this->memberNumber;
    }

    public function setMemberNumber(string $memberNumber): static
    {
        $this->memberNumber = $memberNumber;

        return $this;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getSubscriptionStart(): \DateTimeImmutable
    {
        return $this->subscriptionStart;
    }

    public function setSubscriptionStart(\DateTimeImmutable $subscriptionStart): static
    {
        $this->subscriptionStart = $subscriptionStart;

        return $this;
    }

    public function getSubscriptionEnd(): \DateTimeImmutable
    {
        return $this->subscriptionEnd;
    }

    public function setSubscriptionEnd(\DateTimeImmutable $subscriptionEnd): static
    {
        $this->subscriptionEnd = $subscriptionEnd;

        return $this;
    }

    public function getBlockedUntil(): ?\DateTimeImmutable
    {
        return $this->blockedUntil;
    }

    public function setBlockedUntil(?\DateTimeImmutable $blockedUntil): static
    {
        $this->blockedUntil = $blockedUntil;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getPlan(): MembershipPlan
    {
        return $this->plan;
    }

    public function setPlan(MembershipPlan $plan): static
    {
        $this->plan = $plan;

        return $this;
    }

    public function getHomeSite(): Site
    {
        return $this->homeSite;
    }

    public function setHomeSite(Site $homeSite): static
    {
        $this->homeSite = $homeSite;

        return $this;
    }
}
