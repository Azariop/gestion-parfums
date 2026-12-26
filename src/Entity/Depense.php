<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Depense
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $libelle;

    #[ORM\Column]
    private float $montant;

    #[ORM\Column]
    private \DateTimeImmutable $dateDepense;

    public function __construct(string $libelle, float $montant)
    {
        $this->libelle = $libelle;
        $this->montant = $montant;
        $this->dateDepense = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getLibelle(): string { return $this->libelle; }
    public function getMontant(): float { return $this->montant; }
    public function getDateDepense(): \DateTimeImmutable { return $this->dateDepense; }
}