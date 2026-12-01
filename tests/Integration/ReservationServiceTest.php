<?php

namespace App\Tests\Integration;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\MembershipPlan;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Work;
use App\Enum\CopyStatus;
use App\Enum\Medium;
use App\Enum\ReservationStatus;
use App\Exception\LendingException;
use App\Service\LendingPolicy;
use App\Service\LoanService;
use App\Service\ReservationQueue;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Intégration de la file de réservation sur MySQL (transaction annulée à la fin de chaque test). */
final class ReservationServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private LoanService $loans;
    private ReservationService $reservations;
    private object $clock;
    private Site $site;
    private MembershipPlan $plan;
    private Edition $edition;
    private Copy $copy;
    private Member $alice;
    private Member $bob;
    private Member $carol;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();

        $this->clock = new class implements ClockInterface {
            public \DateTimeImmutable $now;

            public function now(): \DateTimeImmutable
            {
                return $this->now;
            }
        };
        $this->clock->now = new \DateTimeImmutable('2026-12-01 12:00:00');

        $this->loans = new LoanService($this->em, $this->clock, new LendingPolicy());
        $this->reservations = new ReservationService($this->em, $this->clock, new ReservationQueue($this->em, $this->clock));

        $this->site = (new Site())->setName('Site A')->setAddress('1 rue A');
        // Plafond de 2 réservations (comme la formule Découverte)
        $this->plan = (new MembershipPlan())->setName('Découverte')->setMaxLoans(6)->setLoanDays(21)
            ->setMaxRenewals(1)->setRenewalDays(14)->setMaxReservations(2)
            ->setDailyPenaltyCents(20)->setAnnualFeeCents(1500);
        $this->em->persist($this->site);
        $this->em->persist($this->plan);

        $this->edition = $this->makeEdition('Le phare perdu');
        $this->copy = $this->makeCopy($this->edition, 'TEST-000001');
        $this->alice = $this->makeMember('T00001', 'Alice');
        $this->bob = $this->makeMember('T00002', 'Bob');
        $this->carol = $this->makeMember('T00003', 'Carol');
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

    public function testCreateReservationIsWaitingWithTodayDate(): void
    {
        $reservation = $this->reservations->create($this->alice, $this->edition, $this->site);

        self::assertSame(ReservationStatus::WAITING, $reservation->getStatus());
        self::assertEquals(new \DateTimeImmutable('2026-12-01 12:00:00'), $reservation->getCreatedAt());
    }

    public function testReservationCeilingIsEnforced(): void
    {
        $second = $this->makeEdition('La maison oubliée');
        $third = $this->makeEdition('Le jardin secret');
        $this->em->flush(); // les éditions doivent avoir un identifiant avant d'être utilisées dans une requête

        $this->reservations->create($this->alice, $this->edition, $this->site);
        $this->reservations->create($this->alice, $second, $this->site);

        try {
            $this->reservations->create($this->alice, $third, $this->site);
            self::fail('La 3e réservation aurait dû être refusée (plafond de 2).');
        } catch (LendingException $e) {
            self::assertSame(LendingException::RESERVATION_CEILING, $e->getErrorCode());
        }
    }

    public function testDuplicateReservationIsRefused(): void
    {
        $this->reservations->create($this->alice, $this->edition, $this->site);

        try {
            $this->reservations->create($this->alice, $this->edition, $this->site);
            self::fail('Le doublon aurait dû être refusé.');
        } catch (LendingException $e) {
            self::assertSame(LendingException::RESERVATION_DUPLICATE, $e->getErrorCode());
        }
    }

    public function testCannotReserveEditionAlreadyBorrowed(): void
    {
        $this->loans->checkout($this->alice, $this->copy);

        try {
            $this->reservations->create($this->alice, $this->edition, $this->site);
            self::fail('Réserver une édition déjà empruntée aurait dû être refusé.');
        } catch (LendingException $e) {
            self::assertSame(LendingException::ALREADY_BORROWED, $e->getErrorCode());
        }
    }

    public function testReturnGoesToFirstInQueueAndHoldsFiveDays(): void
    {
        [$loan, $alice, $bob] = $this->queueScenario();
        $this->clock->now = new \DateTimeImmutable('2026-12-03 12:00:00');

        $this->loans->giveBack($loan, $this->site);

        self::assertSame(ReservationStatus::READY, $alice->getStatus());
        self::assertSame($this->copy, $alice->getAssignedCopy());
        self::assertEquals(new \DateTimeImmutable('2026-12-08 12:00:00'), $alice->getHoldExpiresAt()); // J+5
        self::assertSame(CopyStatus::ON_HOLD, $this->copy->getStatus());
        self::assertSame(ReservationStatus::WAITING, $bob->getStatus());
    }

    public function testReturnWithoutQueueMakesCopyAvailable(): void
    {
        $loan = $this->loans->checkout($this->carol, $this->copy);

        $this->loans->giveBack($loan, $this->site);

        self::assertSame(CopyStatus::AVAILABLE, $this->copy->getStatus());
    }

    public function testExpiredHoldPassesToNextInQueue(): void
    {
        [$loan, $alice, $bob] = $this->queueScenario();
        $this->clock->now = new \DateTimeImmutable('2026-12-03 12:00:00');
        $this->loans->giveBack($loan, $this->site);
        $this->clock->now = new \DateTimeImmutable('2026-12-09 12:00:00'); // après le 08/12

        $count = $this->reservations->expireOverdue();

        self::assertSame(1, $count);
        self::assertSame(ReservationStatus::EXPIRED, $alice->getStatus());
        self::assertSame(ReservationStatus::READY, $bob->getStatus());
        self::assertSame($this->copy, $bob->getAssignedCopy());
        self::assertEquals(new \DateTimeImmutable('2026-12-14 12:00:00'), $bob->getHoldExpiresAt());
        self::assertSame(CopyStatus::ON_HOLD, $this->copy->getStatus());
    }

    public function testExpiredHoldWithoutFollowerFreesTheCopy(): void
    {
        $loan = $this->loans->checkout($this->carol, $this->copy);
        $alice = $this->reservations->create($this->alice, $this->edition, $this->site);
        $this->loans->giveBack($loan, $this->site);
        $this->clock->now = new \DateTimeImmutable('2026-12-07 12:00:00'); // échéance 06/12 dépassée

        $this->reservations->expireOverdue();

        self::assertSame(ReservationStatus::EXPIRED, $alice->getStatus());
        self::assertSame(CopyStatus::AVAILABLE, $this->copy->getStatus());
    }

    public function testCancelReadyReservationOffersCopyToNext(): void
    {
        [$loan, $alice, $bob] = $this->queueScenario();
        $this->loans->giveBack($loan, $this->site);

        $this->reservations->cancel($alice);

        self::assertSame(ReservationStatus::CANCELLED, $alice->getStatus());
        self::assertSame(ReservationStatus::READY, $bob->getStatus());
        self::assertSame(CopyStatus::ON_HOLD, $this->copy->getStatus());
    }

    public function testHolderPicksUpHeldCopyAndReservationIsFulfilled(): void
    {
        [$loan, $alice] = $this->queueScenario();
        $this->loans->giveBack($loan, $this->site);

        $newLoan = $this->loans->checkout($this->alice, $this->copy);
        $this->em->refresh($alice); // checkout met à jour la réservation par une requête groupée

        self::assertNotNull($newLoan->getId());
        self::assertSame(ReservationStatus::FULFILLED, $alice->getStatus());
        self::assertSame(CopyStatus::ON_LOAN, $this->copy->getStatus());
    }

    /**
     * Carol emprunte l'unique exemplaire ; Alice puis Bob (1 h plus tard) le réservent.
     *
     * @return array{0: Loan, 1: Reservation, 2: Reservation}
     */
    private function queueScenario(): array
    {
        $loan = $this->loans->checkout($this->carol, $this->copy);
        $alice = $this->reservations->create($this->alice, $this->edition, $this->site);
        $this->clock->now = $this->clock->now->modify('+1 hour');
        $bob = $this->reservations->create($this->bob, $this->edition, $this->site);

        return [$loan, $alice, $bob];
    }

    private function makeEdition(string $title): Edition
    {
        $work = (new Work())->setTitle($title)->setFirstPublicationYear(1990);
        $edition = (new Edition())->setWork($work)->setTitle($title)->setLanguage('fr')->setMedium(Medium::BOOK)
            ->setPublicationYear(2010)->setPublisher('Éditions du Phare')->setReplacementPriceCents(1500);
        $this->em->persist($work);
        $this->em->persist($edition);

        return $edition;
    }

    private function makeCopy(Edition $edition, string $barcode): Copy
    {
        $copy = (new Copy())->setEdition($edition)->setHomeSite($this->site)->setCurrentSite($this->site)
            ->setBarcode($barcode)->setStatus(CopyStatus::AVAILABLE);
        $this->em->persist($copy);

        return $copy;
    }

    private function makeMember(string $number, string $firstName): Member
    {
        $member = (new Member())->setMemberNumber($number)->setFirstName($firstName)->setLastName('Test')
            ->setPlan($this->plan)->setHomeSite($this->site)
            ->setSubscriptionStart(new \DateTimeImmutable('2026-06-01'))
            ->setSubscriptionEnd(new \DateTimeImmutable('2027-06-01'));
        $this->em->persist($member);

        return $member;
    }
}
