<?php

namespace App\Form;

use App\Entity\Copy;
use App\Entity\Member;
use App\Enum\CopyStatus;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CheckoutLoanType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('member', EntityType::class, [
                'class' => Member::class,
                'label' => 'Adhérent',
                'choice_label' => static fn (Member $member): string => (string) $member,
                'placeholder' => 'Choisir un adhérent',
                'mapped' => false,
            ])
            ->add('copy', EntityType::class, [
                'class' => Copy::class,
                'label' => 'Exemplaire',
                'choice_label' => static fn (Copy $copy): string => sprintf(
                    '%s — %s',
                    $copy->getBarcode(),
                    $copy->getEdition()->getTitle(),
                ),
                'placeholder' => 'Choisir un exemplaire',
                'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository
                    ->createQueryBuilder('copy')
                    ->andWhere('copy.status IN (:statuses)')
                    ->setParameter('statuses', [CopyStatus::AVAILABLE->value, CopyStatus::ON_HOLD->value]),
                'mapped' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'csrf_token_id' => 'checkout_loan',
        ]);
    }
}
