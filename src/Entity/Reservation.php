<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;

use App\Enum\StatutPaiement;
use App\Enum\StatutReservation;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Chambre $chambre = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'Veuillez choisir une date de début de séjour.')]
    private ?\DateTimeImmutable $dateArrivee = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'Veuillez choisir une date de fin de séjour.')]
    private ?\DateTimeImmutable $dateDepart = null;

    #[ORM\Column]
    #[Assert\Positive(message: 'Au moins 1 personne.')]
    private int $nbPersonnes = 1;

    #[ORM\Column(length: 20, enumType: StatutReservation::class)]
    private StatutReservation $statut = StatutReservation::EN_ATTENTE;

    #[ORM\Column(type: Types::FLOAT)]
    private float $prixTotal = 0.0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    #[ORM\ManyToMany(targetEntity: Service::class, inversedBy: 'reservations')]
    private Collection $services;

    #[ORM\OneToMany(targetEntity: Paiement::class, mappedBy: 'reservation', cascade: ['remove'])]
    private Collection $paiements;

    #[ORM\OneToOne(mappedBy: 'reservation', cascade: ['persist', 'remove'])]
    private ?Avis $avis = null;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->services = new ArrayCollection();
        $this->paiements = new ArrayCollection();
    }

    // RG2 et RG3 : validation métier
    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ($this->dateArrivee && $this->dateDepart && $this->dateDepart <= $this->dateArrivee) {
            $context->buildViolation('La date de fin doit être après la date de début.')
                ->atPath('dateDepart')
                ->addViolation();
        }

        if ($this->chambre && $this->nbPersonnes > $this->chambre->getCapacite()) {
            $context->buildViolation('Cette chambre accepte au maximum {{ max }} personne(s)')
                ->setParameter('{{ max }}', (string) $this->chambre->getCapacite())
                ->atPath('nbPersonnes')
                ->addViolation();
        }
    }

    public function getNombreNuits(): int
    {
        if (!$this->dateArrivee || !$this->dateDepart) {
            return 0;
        }

        return max(0, (int) $this->dateArrivee->diff($this->dateDepart)->days);
    }

    // RG4 : (prix par nuit x nuits) + services
    public function calculerPrixTotal(): float
    {
        $total = 0.0;

        if ($this->chambre) {
            $total += $this->getNombreNuits() * (float) $this->chambre->getPrixNuit();
        }

        foreach ($this->services as $service) {
            $total += (float) $service->getPrix();
        }

        return $this->prixTotal = round($total, 2);
    }

    public function annuler(): void
    {
        $this->statut = StatutReservation::ANNULEE;
    }

    // Annulable tant que le séjour n'a pas commencé
    public function peutEtreAnnulee(): bool
    {
        return in_array($this->statut, [StatutReservation::EN_ATTENTE, StatutReservation::CONFIRMEE], true)
            && $this->dateArrivee !== null
            && $this->dateArrivee > new \DateTimeImmutable('today');
    }

    // RG7 : avis seulement après un séjour terminé, une seule fois
    public function peutDonnerAvis(): bool
    {
        return $this->statut === StatutReservation::TERMINEE && $this->avis === null;
    }

    public function estPayee(): bool
    {
        foreach ($this->paiements as $paiement) {
            if ($paiement->getStatut() === StatutPaiement::REUSSI) {
                return true;
            }
        }

        return false;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateArrivee(): ?\DateTimeImmutable
    {
        return $this->dateArrivee;
    }

    public function setDateArrivee(\DateTimeImmutable $dateArrivee): static
    {
        $this->dateArrivee = $dateArrivee;

        return $this;
    }

    public function getDateDepart(): ?\DateTimeImmutable
    {
        return $this->dateDepart;
    }

    public function setDateDepart(\DateTimeImmutable $dateDepart): static
    {
        $this->dateDepart = $dateDepart;

        return $this;
    }

    public function getNbPersonnes(): ?int
    {
        return $this->nbPersonnes;
    }

    public function setNbPersonnes(int $nbPersonnes): static
    {
        $this->nbPersonnes = $nbPersonnes;

        return $this;
    }

    public function getStatut(): ?StatutReservation
    {
        return $this->statut;
    }

    public function setStatut(StatutReservation $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getPrixTotal(): ?float
    {
        return $this->prixTotal;
    }

    public function setPrixTotal(float $prixTotal): static
    {
        $this->prixTotal = $prixTotal;

        return $this;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $dateCreation): static
    {
        $this->dateCreation = $dateCreation;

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

    public function getChambre(): ?Chambre
    {
        return $this->chambre;
    }

    public function setChambre(?Chambre $chambre): static
    {
        $this->chambre = $chambre;

        return $this;
    }

    /**
     * @return Collection<int, Service>
     */
    public function getServices(): Collection
    {
        return $this->services;
    }

    public function addService(Service $service): static
    {
        if (!$this->services->contains($service)) {
            $this->services->add($service);
        }

        return $this;
    }

    public function removeService(Service $service): static
    {
        $this->services->removeElement($service);

        return $this;
    }

    /**
     * @return Collection<int, Paiement>
     */
    public function getPaiements(): Collection
    {
        return $this->paiements;
    }

    public function addPaiement(Paiement $paiement): static
    {
        if (!$this->paiements->contains($paiement)) {
            $this->paiements->add($paiement);
            $paiement->setReservation($this);
        }

        return $this;
    }

    public function removePaiement(Paiement $paiement): static
    {
        if ($this->paiements->removeElement($paiement)) {
            // set the owning side to null (unless already changed)
            if ($paiement->getReservation() === $this) {
                $paiement->setReservation(null);
            }
        }

        return $this;
    }

    public function getAvis(): ?Avis
    {
        return $this->avis;
    }

    public function setAvis(?Avis $avis): static
    {
        // unset the owning side of the relation if necessary
        if ($avis === null && $this->avis !== null) {
            $this->avis->setReservation(null);
        }

        // set the owning side of the relation if necessary
        if ($avis !== null && $avis->getReservation() !== $this) {
            $avis->setReservation($this);
        }

        $this->avis = $avis;

        return $this;
    }
}
?>