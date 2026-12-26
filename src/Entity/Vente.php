<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Vente
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Parfum $parfum;

    #[ORM\Column(length: 100)]
    private string $acheteur;

    #[ORM\Column]
    private int $quantite;

    #[ORM\Column]
    private float $prix;

    #[ORM\Column]
    private \DateTimeImmutable $dateVente;

    public function __construct(Parfum $parfum, string $acheteur, int $quantite, float $prix)
    {
        $this->parfum = $parfum;
        $this->acheteur = $acheteur;
        $this->quantite = $quantite;
        $this->prix = $prix;
        $this->dateVente = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getParfum(): Parfum { return $this->parfum; }
    public function getAcheteur(): string { return $this->acheteur; }
    public function getQuantite(): int { return $this->quantite; }
    public function getPrix(): float { return $this->prix; }
    public function getDateVente(): \DateTimeImmutable { return $this->dateVente; }
}
