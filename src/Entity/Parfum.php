<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Parfum
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $nom;

    #[ORM\Column]
    private int $stock = 4;

    #[ORM\Column]
    private int $testeurs = 1;

    public function __construct(string $nom, int $stock = 4, int $testeurs = 1)
    {
        $this->nom = $nom;
        $this->stock = $stock;
        $this->testeurs = $testeurs;
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getStock(): int { return $this->stock; }
    public function setStock(int $stock): self { $this->stock = $stock; return $this; }
    public function getTesteurs(): int { return $this->testeurs; }
    public function setTesteurs(int $testeurs): self { $this->testeurs = $testeurs; return $this; }
}