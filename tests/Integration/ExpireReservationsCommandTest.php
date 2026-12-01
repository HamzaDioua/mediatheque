<?php

namespace App\Tests\Integration;

use App\Entity\Edition;
use App\Entity\Member;
use App\Entity\MembershipPlan;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Work;
use App\Enum\Medium;
use App\Enum\ReservationStatus;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ExpireReservationsCommandTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        parent::tearDown();
    }

    public function testCommandExpiresReservationsAndDisplaysTheCount(): void
    {
        $site = (new Site())->setName('Site test expiration')->setAddress('1 rue Test');
        $plan = (new MembershipPlan())->setName('Formule test expiration')->setMaxLoans(3)->setLoanDays(14)
            ->setMaxRenewals(1)->setRenewalDays(7)->setMaxReservations(2)
            ->setDailyPenaltyCents(10)->setAnnualFeeCents(1000);
        $member = (new Member())->setMemberNumber('TEST-EXPIRE')->setFirstName('Test')->setLastName('Expiration')
            ->setPlan($plan)->setHomeSite($site)
            ->setSubscriptionStart(new \DateTimeImmutable('2026-01-01'))
            ->setSubscriptionEnd(new \DateTimeImmutable('2027-01-01'));
        $work = (new Work())->setTitle('Document test expiration')->setFirstPublicationYear(2020);
        $edition = (new Edition())->setWork($work)->setTitle('Document test expiration')->setLanguage('fr')
            ->setMedium(Medium::BOOK)->setPublicationYear(2020)->setPublisher('Éditions test')
            ->setReplacementPriceCents(1000);
        $reservation = (new Reservation())->setMember($member)->setEdition($edition)->setPickupSite($site)
            ->setCreatedAt(new \DateTimeImmutable('2026-01-01'))
            ->setStatus(ReservationStatus::READY)
            ->setHoldExpiresAt(new \DateTimeImmutable('2000-01-01'));

        foreach ([$site, $plan, $member, $work, $edition, $reservation] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        $command = new \App\Command\ExpireReservationsCommand(self::getContainer()->get(ReservationService::class));
        $tester = new CommandTester($command);
        $tester->execute([]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('Réservations expirées : 1', $tester->getDisplay());
        self::assertSame(ReservationStatus::EXPIRED, $reservation->getStatus());
    }
}
