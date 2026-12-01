<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

class ReservationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Reservation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInPlural('Réservations')->setPaginatorPageSize(30);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),
            AssociationField::new('member', 'Adhérent'),
            AssociationField::new('edition', 'Édition'),
            AssociationField::new('pickupSite', 'Site de retrait'),
            ChoiceField::new('status', 'Statut'),
            DateTimeField::new('createdAt', 'Créée le'),
            DateTimeField::new('readyAt', 'Prête le'),
            DateTimeField::new('holdExpiresAt', 'Mise de côté jusqu’au'),
            AssociationField::new('assignedCopy', 'Exemplaire affecté'),
        ];
    }
}
