<?php

namespace App\Form;

use App\Entity\Chambre;
use App\Entity\TypeChambre;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Image;

class ChambreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('numero', TextType::class, ['label' => 'Numéro'])
            ->add('typeChambre', EntityType::class, [
                'class' => TypeChambre::class,
                'choice_label' => 'nom',
                'label' => 'Type de chambre',
                'placeholder' => '-- Choisir un type --',
            ])
            ->add('prixNuit', MoneyType::class, [
                'label' => 'Prix par nuit',
                'currency' => 'TND',
            ])
            ->add('capacite', IntegerType::class, [
                'label' => 'Capacité (personnes)',
                'attr' => ['min' => 1, 'max' => 10],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 5],
            ])
            ->add('imageFiles', FileType::class, [
                'label' => 'Images',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => ['accept' => 'image/*'],
                'constraints' => [
                    new All(new Image(
                        maxSize: '2M',
                        maxSizeMessage: 'Image trop lourde (2 Mo maximum).',
                    )),
                ],
            ])
            ->add('disponible', CheckboxType::class, [
                'label' => 'Disponible',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Chambre::class]);
    }
}