<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MarkType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('mark', ChoiceType::class, [
                'choices' => [
                    '1' => 1,
                    '2' => 2,
                    '3' => 3,
                    '4' => 4,
                    '5' => 5
                ],
                'label' => 'Evaluation de la Recette',
                'attr' => [
                    'class' => 'form-select  w-10'
                ],
                'label_attr' => [
                    'class' => 'form-label mt-2 fw-semibold '
                ],
                'row_attr' => ['class' => 'col-md-6 mb-3 mt-3'],


            ])
            ->add('submit', SubmitType::class, [
                'attr' => [
                    'class' => 'btn btn-primary w-5'
                ],
                'label' => 'AjouterNote', // bouton prend toute la moitié
                'row_attr' => ['class' => 'col-md-6 mb-2 mt-1'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Configure your form options here
        ]);
    }
}
