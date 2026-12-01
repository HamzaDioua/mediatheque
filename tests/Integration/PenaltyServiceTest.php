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
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Exception\LendingException;
use App\Service\LendingPolicy;
use App\Service\LoanService;
use App\Service\PenaltyService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Test d'intégration de PenaltyService sur MySQL (transaction annulée à la fin de chaque test). */
final class PenaltyServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private LoanService $loans;
    private PenaltyService $penalties;
    private Site $site;
    private Copy $copy1;
    private Copy $copy2;
    private Member $alice;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();

        $clock = new class implements ClockInterface {
            public function now(): \DateTimeImmutable
            {
                return new \DateTimeImmutable('2026-12-01 12:00:00');
            }
        };
        $this->loans = new LoanService($this->em, $clock, new LendingPolicy());
        $this->penalties = new PenaltyService($this->em, $clock);

        $this->site = (new Site())->setName('Site A')->setAddress('1 rue A');
        $plan = (new MembershipPlan())->setName('Standard')->setMaxLoans(6)->setLoanDays(21)
            ->setMaxRenewals(1)->setRenewalDays(14)->setMaxReservations(4)
            ->setDailyPenaltyCents(20)->setAnnualFeeCents(3000);
        $work = (new Work())->setTitle('Le phare perdu')->setFirstPublicationYear(1990);
        $edition = (new Edition())->setWork($work)->setTitle('Le phare perdu')->setLanguage('fr')
            ->setMedium(Medium::BOOK)->setPublicationYear(2010)->setPublisher('Éditions du Phare')
            ->setReplacementPriceCents(1500);
        $this->copy1 = $this->makeCopy($edition, 'TEST-000001');
        $this->copy2 = $this->makeCopy($edition, 'TEST-000002');
        $this->alice = (new Member())->setMemberNumber('T00001')->setFirstName('Alice')->setLastName('Test')
            ->setPlan($plan)->setHomeSite($this->site)
            ->setSubscriptionStart(new \DateTimeImmutable('2026-06-01'))
            ->setSubscriptionEnd(new \DateTimeImmutable('2027-06-01'));

        foreach ([$this->site, $plan, $work, $edition, $this->copy1, $this->copy2, $this->alice] as $entity) {
            $this->em->persist($entity);
        }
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

    public function testDeclareLostClosesLoanAndChargesReplacementPrice(): void
    {
        $loan = $this->loans->checkout($this->alice, $this->copy1);

        $penalty = $this->penalties->declareLost($loan);

        self::assertSame(CopyStatus::LOST, $this->copy1->getStatus());
        self::assertNotNull($loan->getReturnedAt());
        self::assertNull($loan->getReturnSite());
        self::assertSame(PenaltyReason::LOST, $penalty->getReason());
        self::assertSame(PenaltyStatus::DUE, $penalty->getStatus());
        self::assertSame(1500, $penalty->getAmountCents());
        self::assertSame($this->alice, $penalty->getMember());
    }

    public function testDeclareLostOnClosedLoanIsRefused(): void
    {
        $loan = $this->loans->checkout($this->alice, $this->copy1);
        $this->loans->giveBack($loan, $this->site);

        try {
            $this->penalties->declareLost($loan);
            self::fail('Un prêt déjà clôturé ne peut pas être déclaré perdu.');
        } catch (LendingException $e) {
            self::assertSame(LendingException::LOAN_CLOSED, $e->getErrorCode());
        }
    }

    public function testDeclareDamagedChargesEnteredAmount(): void
    {
        $loan = $this->loans->checkout($this->alice, $this->copy1);

        $penalty = $this->penalties->declareDamaged($loan, 400);

        self::assertSame(CopyStatus::DAMAGED, $this->copy1->getStatus());
        self::assertNotNull($loan->getReturnedAt());
        self::assertSame(PenaltyReason::DAMAGED, $penalty->getReason());
        self::assertSame(PenaltyStatus::DUE, $penalty->getStatus());
        self::assertSame(400, $penalty->getAmountCents());
    }

    public function testDeclareDamagedRejectsNonPositiveAmount(): void
    {
        $loan = $this->loans->checkout($this->alice, $this->copy1);

        $this->expectException(\InvalidArgumentException::class);
        $this->penalties->declareDamaged($loan, 0);
    }

    public function testSettleMarksPenaltyPaidThenRefusesSecondSettlement(): void
    {
        $penalty = $this->penalties->declareLost($this->loans->checkout($this->alice, $this->copy1));

        $this->penalties->settle($penalty, PenaltyStatus::PAID);
        self::assertSame(PenaltyStatus::PAID, $penalty->getStatus());

        $this->expectException(\DomainException::class);
        $this->penalties->settle($penalty, PenaltyStatus::WAIVED);
    }

    public function testMemberWithUnpaidLostPenaltyCannotBorrow(): void
    {
        $this->penalties->declareLost($this->loans->checkout($this->alice, $this->copy1)); // 15,00 € DUE > seuil de 5,00 €

        $this->expectException(LendingException::class);
        $this->loans->checkout($this->alice, $this->copy2);
    }

    public function testMemberCanBorrowAgainOnceThePenaltyIsPaid(): void
    {
        $penalty = $this->penalties->declareLost($this->loans->checkout($this->alice, $this->copy1));
        $this->penalties->settle($penalty, PenaltyStatus::PAID);

        $loan = $this->loans->checkout($this->alice, $this->copy2);

        self::assertSame(CopyStatus::ON_LOAN, $this->copy2->getStatus());
        self::assertNotNull($loan->getId());
    }

    private function makeCopy(Edition $edition, string $barcode): Copy
    {
        return (new Copy())->setEdition($edition)->setHomeSite($this->site)->setCurrentSite($this->site)
            ->setBarcode($barcode)->setStatus(CopyStatus::AVAILABLE);
    }
}
