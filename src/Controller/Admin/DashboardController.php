<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_LIBRARIAN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly AdminUrlGeneratorInterface $adminUrlGenerator)
    {
    }

    public function index(): Response
    {
        // Page d'accueil : la liste des prêts (à remplacer plus tard par un tableau de bord de statistiques).
        return $this->redirect($this->adminUrlGenerator->setController(LoanCrudController::class)->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Médiathèque — Back-office');
    }

    public function configureMenuItems(): iterable
    {
        return [
            MenuItem::linkToDashboard('Tableau de bord', 'fa fa-home'),
            MenuItem::section('Catalogue'),
            MenuItem::linkTo(WorkCrudController::class, 'Œuvres', 'fa fa-book'),
            MenuItem::linkTo(EditionCrudController::class, 'Éditions', 'fa fa-bookmark'),
            MenuItem::linkTo(ContributorCrudController::class, 'Contributeurs', 'fa fa-user-pen'),
            MenuItem::linkTo(ContributionCrudController::class, 'Contributions', 'fa fa-people-group'),
            MenuItem::linkTo(CopyCrudController::class, 'Exemplaires', 'fa fa-barcode'),
            MenuItem::section('Adhérents'),
            MenuItem::linkTo(MemberCrudController::class, 'Adhérents', 'fa fa-users'),
            MenuItem::linkTo(MembershipPlanCrudController::class, 'Formules', 'fa fa-id-card'),
            MenuItem::section('Circulation'),
            MenuItem::linkTo(LoanCrudController::class, 'Prêts', 'fa fa-right-left'),
            MenuItem::linkTo(ReservationCrudController::class, 'Réservations', 'fa fa-clock'),
            MenuItem::linkTo(TransferCrudController::class, 'Transferts', 'fa fa-truck'),
            MenuItem::linkTo(PenaltyCrudController::class, 'Pénalités', 'fa fa-euro-sign'),
            MenuItem::section('Réseau'),
            MenuItem::linkTo(SiteCrudController::class, 'Sites', 'fa fa-building'),
            MenuItem::linkToUrl('Déconnexion', 'fa fa-right-from-bracket', $this->generateUrl('app_logout')),
        ];
    }
}
