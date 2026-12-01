<?php

namespace App\Controller\Admin;

use App\Entity\MembershipPlan;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class MembershipPlanCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return MembershipPlan::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInPlural('Formules')->setPaginatorPageSize(30);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),
            TextField::new('name', 'Formule'),
            IntegerField::new('maxLoans', 'Prêts max'),
            IntegerField::new('loanDays', 'Durée (jours)'),
            IntegerField::new('maxRenewals', 'Prolongations max'),
            IntegerField::new('renewalDays', 'Prolongation (jours)'),
            IntegerField::new('maxReservations', 'Réservations max'),
            MoneyField::new('dailyPenaltyCents', 'Pénalité / jour')->setCurrency('EUR')->setStoredAsCents(),
            MoneyField::new('annualFeeCents', 'Tarif annuel')->setCurrency('EUR')->setStoredAsCents(),
        ];
    }
}
