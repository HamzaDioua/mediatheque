<?php

namespace App\Controller\Admin;

use App\Entity\Member;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class MemberCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Member::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInPlural('Adhérents')->setPaginatorPageSize(30);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),
            TextField::new('memberNumber', 'N° adhérent'),
            TextField::new('firstName', 'Prénom'),
            TextField::new('lastName', 'Nom'),
            AssociationField::new('plan', 'Formule'),
            AssociationField::new('homeSite', 'Site'),
            DateField::new('subscriptionStart', 'Début abonnement'),
            DateField::new('subscriptionEnd', 'Fin abonnement'),
            DateTimeField::new('blockedUntil', 'Bloqué jusqu’au'),
        ];
    }
}
