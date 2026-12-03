<?php
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ChambreRepository::class)]
#[UniqueEntity(fields: ['numero'], message: 'Ce numéro de chambre existe déjà.')]
class Chambre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    #[Assert\NotBlank(message: 'Le numéro est obligatoire.')]
    private ?string $numero = null;

    #[ORM\Column(type: Types::FLOAT)]
    #[Assert\NotBlank(message: 'Le prix est obligatoire.')]
    #[Assert\Positive(message: 'Le prix doit être positif.')]
    private ?float $prixNuit = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'La capacité est obligatoire.')]
    #[Assert\Range(min: 1, max: 10, notInRangeMessage: 'La capacité doit être entre {{ min }} et {{ max }}.')]
    private ?int $capacite = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    #[Assert\Length(min: 20, max: 2000)]
    private ?string $description = null;

    // Ex : "a1.jpg,b2.jpg" (implode à l'écriture, explode à la lecture)
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $images = null;

    #[ORM\Column]
    private bool $disponible = true;

    #[ORM\ManyToOne(inversedBy: 'chambres')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez un type de chambre.')]
    private ?TypeChambre $typeChambre = null;

    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'chambre')]
    private Collection $reservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }

    public function __toString(): string
    {
        return 'Chambre ' . $this->numero;
    }

    // explode : chaîne -> tableau
    public function getImagesArray(): array
    {
        if ($this->images === null || $this->images === '') {
            return [];
        }

        return array_values(array_filter(explode(',', $this->images)));
    }

    // implode : tableau -> chaîne
    public function setImagesFromArray(array $images): static
    {
        $images = array_values(array_filter($images));
        $this->images = $images === [] ? null : implode(',', $images);

        return $this;
    }

    public function getPremiereImage(): ?string
    {
        return $this->getImagesArray()[0] ?? null;
    }
}
?>