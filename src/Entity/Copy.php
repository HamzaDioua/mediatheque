<?php

namespace App\Entity;

use App\Enum\CopyStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'document_copy')]
class Copy
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    private string $barcode;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: CopyStatus::class)]
    private CopyStatus $status = CopyStatus::AVAILABLE;

    #[ORM\ManyToOne(targetEntity: Edition::class, inversedBy: 'copies')]
    #[ORM\JoinColumn(nullable: false)]
    private Edition $edition;

    #[ORM\ManyToOne(targetEntity: Site::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Site $homeSite;

    #[ORM\ManyToOne(targetEntity: Site::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Site $currentSite;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return $this->barcode ?? '';
    }

    public function getBarcode(): string
    {
        return $this->barcode;
    }

    public function setBarcode(string $barcode): static
    {
        $this->barcode = $barcode;

        return $this;
    }

    public function getStatus(): CopyStatus
    {
        return $this->status;
    }

    public function setStatus(CopyStatus $status): static
    {
        $this->status = $status;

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

    public function getHomeSite(): Site
    {
        return $this->homeSite;
    }

    public function setHomeSite(Site $homeSite): static
    {
        $this->homeSite = $homeSite;

        return $this;
    }

    public function getCurrentSite(): Site
    {
        return $this->currentSite;
    }

    public function setCurrentSite(Site $currentSite): static
    {
        $this->currentSite = $currentSite;

        return $this;
    }
}
