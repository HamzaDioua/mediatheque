<?php

namespace App\Tests\Functional;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\MembershipPlan;
use App\Entity\Site;
use App\Entity\User;
use App\Entity\Work;
use App\Enum\CopyStatus;
use App\Enum\Medium;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class LoanReturnTest extends WebTestCase
{
    /** @var list<array{class-string, int}> */
    private array $entitiesToRemove = [];

    public function testLibrarianCanReturnCopyToAnotherSite(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $siteA = (new Site())->setName('Retour test - Site A');
        $siteB = (new Site())->setName('Retour test - Site B');
        $plan = (new MembershipPlan())->setName('Retour test')
            ->setMaxLoans(3)->setLoanDays(21)->setMaxRenewals(1)->setRenewalDays(7)
            ->setMaxReservations(2)->setDailyPenaltyCents(10)->setAnnualFeeCents(1000);
        $member = (new Member())->setMemberNumber('RET-'.bin2hex(random_bytes(5)))
            ->setFirstName('Test')->setLastName('Retour')
            ->setPlan($plan)->setHomeSite($siteA)
            ->setSubscriptionStart(new \DateTimeImmutable('2026-01-01'))
            ->setSubscriptionEnd(new \DateTimeImmutable('2099-01-01'));
        $work = (new Work())->setTitle('Œuvre de test retour');
        $edition = (new Edition())->setTitle('Édition de test retour')
            ->setMedium(Medium::BOOK)->setWork($work);
        $barcode = 'RET-'.bin2hex(random_bytes(5));
        $copy = (new Copy())->setBarcode($barcode)->setEdition($edition)
            ->setHomeSite($siteA)->setCurrentSite($siteA)->setStatus(CopyStatus::ON_LOAN);
        $loan = (new Loan())->setCopy($copy)->setMember($member)->setCheckoutSite($siteA)
            ->setLoanedAt(new \DateTimeImmutable('2026-01-01'))
            ->setDueAt(new \DateTimeImmutable('2099-01-01'));
        $admin = (new User())
            ->setEmail(sprintf('return-%s@example.test', bin2hex(random_bytes(5))))
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($admin, 'test-password'));

        foreach ([$siteA, $siteB, $plan, $member, $work, $edition, $copy, $loan, $admin] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        foreach ([$loan, $copy, $member, $edition, $work, $plan, $siteA, $siteB, $admin] as $entity) {
            $this->entitiesToRemove[] = [$entity::class, $entity->getId()];
        }

        $client->loginUser($admin);
        $crawler = $client->request('GET', '/admin');
        if ($client->getResponse()->isRedirect()) {
            $crawler = $client->followRedirect();
        }

        $row = $crawler->filterXPath(sprintf('//tr[.//td[contains(., "%s")]]', $barcode));
        self::assertCount(1, $row);
        $crawler = $client->click($row->selectLink('Rendre')->link());
        self::assertResponseIsSuccessful();
        self::assertSame('Retour test - Site A', $crawler->filter('select[name="return_loan[site]"] option[selected]')->text());
        self::assertStringContainsString('Retour test - Site B', $crawler->filter('select[name="return_loan[site]"]')->text());

        $form = $crawler->selectButton('Confirmer le retour')->form();
        $form['return_loan[site]'] = (string) $siteB->getId();
        $client->submit($form);
        self::assertResponseRedirects();

        $entityManager->clear();
        $savedLoan = $entityManager->find(Loan::class, $loan->getId());
        self::assertInstanceOf(Loan::class, $savedLoan);
        self::assertSame($siteB->getId(), $savedLoan->getReturnSite()?->getId());
        self::assertSame($siteB->getId(), $savedLoan->getCopy()->getCurrentSite()->getId());
    }

    protected function tearDown(): void
    {
        if (self::$kernel instanceof \Symfony\Component\HttpKernel\KernelInterface) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            foreach ($this->entitiesToRemove as [$class, $id]) {
                $entity = $entityManager->find($class, $id);
                if (null !== $entity) {
                    $entityManager->remove($entity);
                }
            }
            $entityManager->flush();
        }

        parent::tearDown();
    }
}
