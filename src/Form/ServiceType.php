<?php

namespace App\Form;

use App\Entity\Service;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ServiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom du service'])
            ->add('description', TextareaType::class, [
                'required' => false,
                'attr' => ['rows' => 4],
            ])
            ->add('prix', MoneyType::class, [
                'currency' => 'EUR',
                'label' => 'Prix',
            ])
            // Champ non lié à l'entité : on traite les fichiers dans le contrôleur
            ->add('imagesFiles', FileType::class, [
                'label' => 'Images (JPG, PNG ou WEBP, 2 Mo maximum chacune)',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Assert\Count(max: 5, maxMessage: 'Maximum 5 images à la fois.'),
                    new Assert\All([
                        new Assert\Image(
                            maxSize: '2M',
                            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                            maxSizeMessage: 'Chaque image ne doit pas dépasser 2 Mo.',
                            mimeTypesMessage: 'Formats autorisés : JPG, PNG, WEBP.',
                        ),
                    ]),
                ],
            ]);

        // En modification : cases à cocher pour supprimer des images existantes
        $service = $builder->getData();
        if ($service instanceof Service && $service->getImagesArray() !== []) {
            $existantes = $service->getImagesArray();

            $builder->add('imagesToDelete', ChoiceType::class, [
                'choices' => array_combine($existantes, $existantes),
                'multiple' => true,
                'expanded' => true,
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Service::class]);
    }
}