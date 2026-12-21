<?php

namespace App\Form;

use App\Entity\Reservation;
use App\Entity\Service;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $aujourdhui = new \DateTimeImmutable('today');
        $demain = $aujourdhui->modify('+1 day');

        $builder
            ->add('dateArrivee', DateType::class, [
                'label' => 'Arrivée',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['min' => $aujourdhui->format('Y-m-d')],
                'constraints' => [
                    new Assert\GreaterThanOrEqual('today', message: 'La date ne peut pas être dans le passé.'),
                ],
            ])
            ->add('dateDepart', DateType::class, [
                'label' => 'Départ',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['min' => $demain->format('Y-m-d')],
            ])
            ->add('nbPersonnes', IntegerType::class, [
                'label' => 'Nombre de personnes',
                'attr' => ['min' => 1],
            ])
            ->add('services', EntityType::class, [
                'class' => Service::class,
                'choice_label' => fn (Service $s) => $s->getNom() . ' (+' . number_format($s->getPrix(), 2, ',', ' ') . ' €)',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'by_reference' => false,
                'label' => 'Services additionnels',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Reservation::class]);
    }
}
