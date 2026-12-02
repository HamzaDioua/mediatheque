<?php

namespace App\Form;

use App\Entity\Site;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ReturnLoanType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('site', EntityType::class, [
            'class' => Site::class,
            'label' => 'Site de retour',
            'choice_label' => 'name',
            'placeholder' => 'Choisir un site',
            'data' => $options['default_site'],
            'mapped' => false,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'csrf_token_id' => 'return_loan',
        ]);
        $resolver->setRequired('default_site');
        $resolver->setAllowedTypes('default_site', Site::class);
    }
}
