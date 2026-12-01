<?php

namespace App\Tests\Integration;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Member;
use App\Entity\MembershipPlan;
use App\Entity\Site;
use App\Entity\Work;
use App\Enum\CopyStatus;
use App\Enum\Medium;
use App\Exception\LendingException;
use App\Service\LendingPolicy;
use App\Service\LoanService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Test d'intégration : LoanService + vraie base MySQL (mediatheque_test).
 * Chaque test tourne dans une transaction annulée à la fin : la base reste vide.
 */
final class LoanServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private LoanService $service;
    private object $clock;
    private Site $siteA;
    private Site $siteB;
    private Copy $copy;
    private Member $alice;
    private Member $bob;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();

        // Horloge modifiable : on peut « avancer le temps » dans un test.
        $this->clock = new class implements ClockInterface {
            public \DateTimeImmutable $now;

            public function now(): \DateTimeImmutable
            {
                return $this->now;
            }
        };
        $this->clock->now = new \DateTimeImmutable('2026-12-01 12:00:00');

        $this->service = new LoanService($this->em, $this->clock, new LendingPolicy());

        $this->siteA = (new Site())->setName('Site A')->setAddress('1 rue A');
        $this->siteB = (new Site())->setName('Site B')->setAddress('2 rue B');

        // Formule « Standard » (voir docs/DECISIONS.md) : 6 prêts, 21 j, 1 prolongation de 14 j, 0,20 €/jour
        $plan = (new MembershipPlan())->setName('Standard')->setMaxLoans(6)->setLoanDays(21)
            ->setMaxRenewals(1)->setRenewalDays(14)->setMaxReservations(4)
            ->setDailyPenaltyCents(20)->setAnnualFeeCents(3000);

        $work = (new Work())->setTitle('Le phare perdu')->setFirstPublicationYear(1990);
        $edition = (new Edition())->setWork($work)->setTitle('Le phare perdu')->setLanguage('fr')
            ->setMedium(Medium::BOOK)->setPublicationYear(2010)->setPublisher('Éditions du Phare')
            ->setReplacementPriceCents(1500);
        $this->copy = (new Copy())->setEdition($edition)->setHomeSite($this->siteA)->setCurrentSite($this->siteA)
            ->setBarcode('TEST-000001')->setStatus(CopyStatus::AVAILABLE);

        $this->alice = $this->makeMember('T00001', 'Alice', $plan);
        $this->bob = $this->makeMember('T00002', 'Bob', $plan);

        foreach ([$this->siteA, $this->siteB, $plan, $work, $edition, $this->copy, $this->alice, $this->bob] as $entity) {
            $this->em->persist($entity);
        }
        // Flush obligatoire : le verrou (refresh PESSIMISTIC_WRITE) relit la ligne en base.
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        parent::tearDown();
    }

    public function testCheckoutCreatesLoanAndMarksCopyOnLoan(): void
    {
        $loan = $this->service->checkout($this->alice, $this->copy);

        self::assertNotNull($loan->getId());
        self::assertSame(CopyStatus::ON_LOAN, $this->copy->getStatus());
        self::assertEquals(new \DateTimeImmutable('2026-12-22 12:00:00'), $loan->getDueAt()); // +21 jours
    }

    public function testSecondCheckoutOfSameCopyIsRefused(): void
    {
        $this->service->checkout($this->alice, $this->copy);

        try {
            $this->service->checkout($this->bob, $this->copy);
            self::fail('Le second prêt du même exemplaire aurait dû être refusé.');
        } catch (LendingException $e) {
            self::assertSame(LendingException::COPY_UNAVAILABLE, $e->getErrorCode());
        }
    }

    public function testGiveBackOnAnotherSiteMovesTheCopyThere(): void
    {
        $loan = $this->service->checkout($this->alice, $this->copy);
        $this->clock->now = new \DateTimeImmutable('2026-12-10 12:00:00'); // dans les délais

        $penalty = $this->service->giveBack($loan, $this->siteB);

        self::assertNull($penalty);
        self::assertSame(CopyStatus::AVAILABLE, $this->copy->getStatus());
        self::assertSame($this->siteB, $this->copy->getCurrentSite());
        self::assertSame($this->siteA, $this->copy->getHomeSite()); // le site d'origine ne change pas
        self::assertNotNull($loan->getReturnedAt());
    }

    public function testLateReturnCreatesPenalty(): void
    {
        $loan = $this->service->checkout($this->alice, $this->copy);
        $this->clock->now = new \DateTimeImmutable('2026-12-25 12:00:00'); // échéance le 22 : 3 jours de retard

        $penalty = $this->service->giveBack($loan, $this->siteA);

        self::assertNotNull($penalty);
        self::assertSame(60, $penalty->getAmountCents()); // 3 j x 0,20 €
    }

    public function testRenewExtendsDueDateOnce(): void
    {
        $loan = $this->service->checkout($this->alice, $this->copy);

        $this->service->renew($loan);

        self::assertEquals(new \DateTimeImmutable('2027-01-05 12:00:00'), $loan->getDueAt()); // 22/12 + 14 j
        self::assertSame(1, $loan->getRenewalsCount());
    }

    public function testSecondRenewalIsRefusedWhenCeilingReached(): void
    {
        $loan = $this->service->checkout($this->alice, $this->copy);
        $this->service->renew($loan);

        try {
            $this->service->renew($loan);
            self::fail('La seconde prolongation aurait dû être refusée (plafond de 1 pour Standard).');
        } catch (LendingException $e) {
            self::assertSame(LendingException::RENEWALS_EXHAUSTED, $e->getErrorCode());
        }
    }

    private function makeMember(string $number, string $firstName, MembershipPlan $plan): Member
    {
        return (new Member())->setMemberNumber($number)->setFirstName($firstName)->setLastName('Test')
            ->setPlan($plan)->setHomeSite($this->siteA)
            ->setSubscriptionStart(new \DateTimeImmutable('2026-06-01'))
            ->setSubscriptionEnd(new \DateTimeImmutable('2027-06-01'));
    }
}
