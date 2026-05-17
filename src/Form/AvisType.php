<?php

namespace App\Form;

use App\Entity\Avis;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AvisType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('note', ChoiceType::class, [
                'choices' => [
                    '⭐ 1 — Très mauvais' => 1,
                    '⭐⭐ 2 — Mauvais'     => 2,
                    '⭐⭐⭐ 3 — Correct'    => 3,
                    '⭐⭐⭐⭐ 4 — Bien'      => 4,
                    '⭐⭐⭐⭐⭐ 5 — Excellent' => 5,
                ],
                'label'    => 'Note',
                'expanded' => false,
                'multiple' => false,
                'attr'     => ['class' => 'avis-note-select'],
            ])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Votre commentaire',
                'attr'  => [
                    'rows'        => 4,
                    'placeholder' => 'Partagez votre expérience avec ce produit...',
                    'class'       => 'avis-textarea',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Avis::class]);
    }
}