<?php

namespace App\Entity;

use App\Enum\Medium;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'edition')]
class Edition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, nullable: true, unique: true)]
    private ?string $isbn = null;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $publisher = null;

    #[ORM\Column(length: 5, options: ['default' => 'fr'])]
    private string $language = 'fr';

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $publicationYear = null;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: Medium::class)]
    private Medium $medium = Medium::BOOK;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $coverUrl = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $replacementPriceCents = 0;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $needsReview = false;

    #[ORM\ManyToOne(targetEntity: Work::class, inversedBy: 'editions')]
    #[ORM\JoinColumn(nullable: false)]
    private Work $work;

    /** @var Collection<int, Contribution> */
    #[ORM\OneToMany(targetEntity: Contribution::class, mappedBy: 'edition')]
    private Collection $contributions;

    /** @var Collection<int, Copy> */
    #[ORM\OneToMany(targetEntity: Copy::class, mappedBy: 'edition')]
    private Collection $copies;

    public function __construct()
    {
        $this->contributions = new ArrayCollection();
        $this->copies = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return ($this->title ?? '').($this->isbn ? ' ('.$this->isbn.')' : '');
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function setIsbn(?string $isbn): static
    {
        $this->isbn = $isbn;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getPublisher(): ?string
    {
        return $this->publisher;
    }

    public function setPublisher(?string $publisher): static
    {
        $this->publisher = $publisher;

        return $this;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function setLanguage(string $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function getPublicationYear(): ?int
    {
        return $this->publicationYear;
    }

    public function setPublicationYear(?int $publicationYear): static
    {
        $this->publicationYear = $publicationYear;

        return $this;
    }

    public function getMedium(): Medium
    {
        return $this->medium;
    }

    public function setMedium(Medium $medium): static
    {
        $this->medium = $medium;

        return $this;
    }

    public function getCoverUrl(): ?string
    {
        return $this->coverUrl;
    }

    public function setCoverUrl(?string $coverUrl): static
    {
        $this->coverUrl = $coverUrl;

        return $this;
    }

    public function getReplacementPriceCents(): int
    {
        return $this->replacementPriceCents;
    }

    public function setReplacementPriceCents(int $replacementPriceCents): static
    {
        $this->replacementPriceCents = $replacementPriceCents;

        return $this;
    }

    public function isNeedsReview(): bool
    {
        return $this->needsReview;
    }

    public function setNeedsReview(bool $needsReview): static
    {
        $this->needsReview = $needsReview;

        return $this;
    }

    public function getWork(): Work
    {
        return $this->work;
    }

    public function setWork(Work $work): static
    {
        $this->work = $work;

        return $this;
    }

    /** @return Collection<int, Contribution> */
    public function getContributions(): Collection
    {
        return $this->contributions;
    }

    /** @return Collection<int, Copy> */
    public function getCopies(): Collection
    {
        return $this->copies;
    }
}
