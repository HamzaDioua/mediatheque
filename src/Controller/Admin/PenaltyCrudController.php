<?php

namespace App\Controller\Admin;

use App\Entity\Penalty;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;

class PenaltyCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Penalty::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInPlural('Pénalités')->setPaginatorPageSize(30);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),
            AssociationField::new('member', 'Adhérent'),
            AssociationField::new('loan', 'Prêt'),
            MoneyField::new('amountCents', 'Montant')->setCurrency('EUR')->setStoredAsCents(),
            ChoiceField::new('reason', 'Motif'),
            ChoiceField::new('status', 'Statut'),
            DateTimeField::new('createdAt', 'Créée le'),
        ];
    }
}
