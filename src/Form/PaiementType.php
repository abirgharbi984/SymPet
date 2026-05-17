<?php

namespace App\Form;

use App\Enum\ModePaiement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PaiementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('modePaiement', EnumType::class, [
                'class'        => ModePaiement::class,
                'label'        => 'Choisissez votre mode de paiement',
                'expanded'     => true,
                'multiple'     => false,
                'data'         => ModePaiement::PAYPAL, // ← mode de paiement par défaut
                'choice_label' => fn(ModePaiement $m) => $m->label(),
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Continuer vers le paiement',
                'attr'  => ['class' => 'btn-commande w-100 mt-3'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}