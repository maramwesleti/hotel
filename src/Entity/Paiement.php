<?php

namespace App\Entity;

use App\Repository\PaiementRepository;
use Doctrine\ORM\Mapping as ORM;

use App\Enum\StatutPaiement;
use Doctrine\DBAL\Types\Types;

#[ORM\Entity(repositoryClass: PaiementRepository::class)]
class Paiement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'paiements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Reservation $reservation = null;

    #[ORM\Column(type: Types::FLOAT)]
    private float $montant = 0.0;

    // Stripe ne supporte pas le TND : utiliser eur ou usd
    #[ORM\Column(length: 3)]
    private string $devise = 'eur';

    #[ORM\Column(length: 20, enumType: StatutPaiement::class)]
    private StatutPaiement $statut = StatutPaiement::EN_ATTENTE;

    #[ORM\Column(length: 255, nullable: true, unique: true)]
    private ?string $stripeSessionId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripePaymentIntentId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $datePaiement;

    public function __construct()
    {
        $this->datePaiement = new \DateTimeImmutable();
    }
}
