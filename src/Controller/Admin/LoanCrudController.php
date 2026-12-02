<?php

namespace App\Controller\Admin;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Site;
use App\Exception\LendingException;
use App\Form\CheckoutLoanType;
use App\Form\ReturnLoanType;
use App\Service\LoanService;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class LoanCrudController extends AbstractCrudController
{
    private const RETURN_CSRF_TOKEN = 'loan-return';
    private const RENEW_CSRF_TOKEN = 'loan-renew';

    public function __construct(
        private readonly LoanService $loanService,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Loan::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        $checkoutAction = Action::new('checkout', 'Prêter', 'fa fa-book-open')
            ->createAsGlobalAction()
            ->linkToCrudAction('checkout');

        $returnAction = Action::new('returnLoan', 'Rendre', 'fa fa-rotate-left')
            ->linkToUrl(fn (Loan $loan): string => $this->actionUrl('returnLoan', $loan, self::RETURN_CSRF_TOKEN))
            ->displayIf(static fn (Loan $loan): bool => null === $loan->getReturnedAt());

        $renewAction = Action::new('renewLoan', 'Prolonger', 'fa fa-calendar-plus')
            ->linkToUrl(fn (Loan $loan): string => $this->actionUrl('renewLoan', $loan, self::RENEW_CSRF_TOKEN))
            ->renderAsForm()
            ->displayIf(static fn (Loan $loan): bool => null === $loan->getReturnedAt());

        return $actions
            ->remove(Crud::PAGE_INDEX, Action::NEW)
            ->remove(Crud::PAGE_INDEX, Action::EDIT)
            ->remove(Crud::PAGE_INDEX, Action::DELETE)
            ->remove(Crud::PAGE_DETAIL, Action::EDIT)
            ->remove(Crud::PAGE_DETAIL, Action::DELETE)
            ->add(Crud::PAGE_INDEX, $checkoutAction)
            ->add(Crud::PAGE_INDEX, $returnAction)
            ->add(Crud::PAGE_INDEX, $renewAction);
    }

    #[AdminRoute(options: ['methods' => ['GET', 'POST']])]
    public function checkout(AdminContext $context, Request $request): Response
    {
        $form = $this->createForm(CheckoutLoanType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $member = $form->get('member')->getData();
            $copy = $form->get('copy')->getData();
            if (!$member instanceof Member || !$copy instanceof Copy) {
                throw new \LogicException('Le formulaire de prêt doit fournir un adhérent et un exemplaire.');
            }

            try {
                $this->loanService->checkout($member, $copy);
                $this->addFlash('success', 'Le prêt a été créé.');

                return $this->redirectToLoanList();
            } catch (LendingException $exception) {
                $this->addFlash('danger', sprintf('Impossible de créer le prêt : %s.', $exception->getMessage()));
            }
        }

        return $this->render('admin/loan/checkout.html.twig', [
            'form' => $form,
            'loanListUrl' => $this->getLoanListUrl(),
        ]);
    }

    #[AdminRoute(options: ['methods' => ['GET', 'POST']])]
    public function returnLoan(AdminContext $context, Request $request): Response
    {
        $loan = $this->getLoan($context);
        $this->assertValidCsrfToken($request, self::RETURN_CSRF_TOKEN);
        $form = $this->createForm(ReturnLoanType::class, null, [
            'default_site' => $loan->getCheckoutSite(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $returnSite = $form->get('site')->getData();
            if (!$returnSite instanceof Site) {
                throw new \LogicException('Le formulaire de retour doit fournir un site.');
            }

            try {
                $this->loanService->giveBack($loan, $returnSite);
                $this->addFlash('success', 'Le prêt a été rendu.');

                return $this->redirectToLoanList();
            } catch (LendingException $exception) {
                $this->addFlash('danger', sprintf('Impossible de rendre le prêt : %s.', $exception->getMessage()));
            }
        }

        return $this->render('admin/loan/return.html.twig', [
            'form' => $form,
            'loan' => $loan,
            'loanListUrl' => $this->getLoanListUrl(),
        ]);
    }

    #[AdminRoute(options: ['methods' => ['POST']])]
    public function renewLoan(AdminContext $context, Request $request): RedirectResponse
    {
        $loan = $this->getLoan($context);
        $this->assertValidCsrfToken($request, self::RENEW_CSRF_TOKEN);

        try {
            $this->loanService->renew($loan);
            $this->addFlash('success', 'Le prêt a été prolongé.');
        } catch (LendingException $exception) {
            $this->addFlash('danger', sprintf('Impossible de prolonger le prêt : %s.', $exception->getMessage()));
        }

        return $this->redirectToLoanList();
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

    private function getLoan(AdminContext $context): Loan
    {
        $loan = $context->getEntity()->getInstance();
        if (!$loan instanceof Loan) {
            throw new \LogicException('Le prêt associé à cette action est introuvable.');
        }

        return $loan;
    }

    private function assertValidCsrfToken(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $request->query->getString('token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    private function actionUrl(string $action, Loan $loan, string $tokenId): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction($action)
            ->setEntityId($loan->getId())
            ->set('token', $this->csrfTokenManager->getToken($tokenId)->getValue())
            ->generateUrl();
    }

    private function redirectToLoanList(): RedirectResponse
    {
        return $this->redirect($this->getLoanListUrl());
    }

    private function getLoanListUrl(): string
    {
        return $this->adminUrlGenerator
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }
}
