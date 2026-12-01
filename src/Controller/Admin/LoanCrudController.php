<?php

namespace App\Controller\Admin;

use App\Entity\Loan;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

class LoanCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Loan::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInPlural('Prêts')->setPaginatorPageSize(30);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),
            AssociationField::new('copy', 'Exemplaire'),
            AssociationField::new('member', 'Adhérent'),
            AssociationField::new('checkoutSite', 'Site de prêt'),
            DateTimeField::new('loanedAt', 'Prêté le'),
            DateTimeField::new('dueAt', 'À rendre le'),
            DateTimeField::new('returnedAt', 'Rendu le'),
            AssociationField::new('returnSite', 'Site de retour'),
            IntegerField::new('renewalsCount', 'Prolongations'),
        ];
    }
}
