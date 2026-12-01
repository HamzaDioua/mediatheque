<?php

namespace App\Entity;

use App\Enum\ContributionRole;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'contribution')]
class Contribution
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: ContributionRole::class)]
    private ContributionRole $role = ContributionRole::AUTHOR;

    #[ORM\Column(type: Types::INTEGER)]
    private int $sortOrder = 0;

    #[ORM\ManyToOne(targetEntity: Edition::class, inversedBy: 'contributions')]
    #[ORM\JoinColumn(nullable: false)]
    private Edition $edition;

    #[ORM\ManyToOne(targetEntity: Contributor::class, inversedBy: 'contributions')]
    #[ORM\JoinColumn(nullable: false)]
    private Contributor $contributor;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return 'Contribution #'.$this->id;
    }

    public function getRole(): ContributionRole
    {
        return $this->role;
    }

    public function setRole(ContributionRole $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): static
    {
        $this->sortOrder = $sortOrder;

        return $this;
    }

    public function getEdition(): Edition
    {
        return $this->edition;
    }

    public function setEdition(Edition $edition): static
    {
        $this->edition = $edition;

        return $this;
    }

    public function getContributor(): Contributor
    {
        return $this->contributor;
    }

    public function setContributor(Contributor $contributor): static
    {
        $this->contributor = $contributor;

        return $this;
    }
}
