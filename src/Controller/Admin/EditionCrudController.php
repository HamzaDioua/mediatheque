<?php

namespace App\Controller\Admin;

use App\Entity\Edition;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class EditionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Edition::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInPlural('Éditions')->setPaginatorPageSize(30);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),
            AssociationField::new('work', 'Œuvre'),
            TextField::new('title', 'Titre'),
            TextField::new('isbn', 'ISBN'),
            TextField::new('publisher', 'Éditeur'),
            TextField::new('language', 'Langue'),
            IntegerField::new('publicationYear', 'Année'),
            ChoiceField::new('medium', 'Support'),
            MoneyField::new('replacementPriceCents', 'Prix de remplacement')->setCurrency('EUR')->setStoredAsCents(),
            BooleanField::new('needsReview', 'À vérifier'),
            TextField::new('coverUrl', 'Couverture'),
        ];
    }
}
