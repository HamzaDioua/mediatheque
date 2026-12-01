<?php

namespace App\Tests\Unit;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\MembershipPlan;
use App\Enum\CopyStatus;
use App\Exception\LendingException as E;
use App\Service\LendingPolicy;
use PHPUnit\Framework\TestCase;

/** Un test par scénario des specs openspec-pack/changes/add-lending-rules et add-penalties. */
final class LendingPolicyTest extends TestCase
{
    private LendingPolicy $policy;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->policy = new LendingPolicy();
        $this->now = new \DateTimeImmutable('2026-12-01 10:00:00');
    }

    // ---------- Fabriques ----------
    private function plan(string $name, int $maxLoans, int $days, int $maxRenewals, int $renewalDays, int $dailyCents): MembershipPlan
    {
        return (new MembershipPlan())->setName($name)->setMaxLoans($maxLoans)->setLoanDays($days)
            ->setMaxRenewals($maxRenewals)->setRenewalDays($renewalDays)->setDailyPenaltyCents($dailyCents);
    }

    private function decouverte(): MembershipPlan
    {
        return $this->plan('Découverte', 3, 14, 1, 7, 10);
    }

    private function standard(): MembershipPlan
    {
        return $this->plan('Standard', 6, 21, 1, 14, 20);
    }

    private function member(MembershipPlan $plan, string $subscriptionEnd = '2027-06-01'): Member
    {
        return (new Member())->setPlan($plan)->setSubscriptionEnd(new \DateTimeImmutable($subscriptionEnd));
    }

    private function copy(CopyStatus $status = CopyStatus::AVAILABLE, int $replacementCents = 1500): Copy
    {
        $edition = (new Edition())->setReplacementPriceCents($replacementCents);

        return (new Copy())->setEdition($edition)->setStatus($status);
    }

    private function loan(Member $member, string $dueAt, int $renewals = 0, ?string $returnedAt = null, int $replacementCents = 1500): Loan
    {
        $loan = (new Loan())->setMember($member)->setCopy($this->copy(CopyStatus::ON_LOAN, $replacementCents))
            ->setDueAt(new \DateTimeImmutable($dueAt))->setRenewalsCount($renewals);
        if (null !== $returnedAt) {
            $loan->setReturnedAt(new \DateTimeImmutable($returnedAt));
        }

        return $loan;
    }

    private function assertRefused(string $expectedCode, callable $action): void
    {
        try {
            $action();
        } catch (E $e) {
            $this->assertSame($expectedCode, $e->getErrorCode());

            return;
        }
        $this->fail(sprintf('Un refus « %s » était attendu, mais l\'opération a été acceptée.', $expectedCode));
    }

    // ---------- Plafond de prêts ----------
    public function testPlafondAtteintRefuseLeQuatriemePretDecouverte(): void
    {
        $member = $this->member($this->decouverte());
        $this->assertRefused(E::CEILING_REACHED, fn () => $this->policy->assertCanBorrow($member, $this->copy(), 3, 0, $this->now));
    }

    public function testPlafondNonAtteintAccepteLeTroisieme(): void
    {
        $member = $this->member($this->decouverte());
        $this->policy->assertCanBorrow($member, $this->copy(), 2, 0, $this->now);
        $this->addToAssertionCount(1); // aucune exception = prêt accepté
    }

    // ---------- Durée de prêt ----------
    public function testEcheanceStandardVingtEtUnJours(): void
    {
        $member = $this->member($this->standard());
        $due = $this->policy->dueDate($member, new \DateTimeImmutable('2026-12-01 10:00:00'));
        $this->assertSame('2026-12-22', $due->format('Y-m-d'));
    }

    // ---------- Éligibilité ----------
    public function testAbonnementExpireRefuse(): void
    {
        $member = $this->member($this->standard(), '2026-11-30');
        $this->assertRefused(E::SUBSCRIPTION_EXPIRED, fn () => $this->policy->assertCanBorrow($member, $this->copy(), 0, 0, $this->now));
    }

    public function testAbonnementValideLeJourMemeDeLEcheance(): void
    {
        $member = $this->member($this->standard(), '2026-12-01');
        $this->policy->assertCanBorrow($member, $this->copy(), 0, 0, $this->now);
        $this->addToAssertionCount(1);
    }

    public function testPenalitesImpayeesAuSeuilRefusent(): void
    {
        $member = $this->member($this->standard());
        $this->assertRefused(E::UNPAID_PENALTIES, fn () => $this->policy->assertCanBorrow($member, $this->copy(), 0, 500, $this->now));
    }

    public function testPenalitesSousLeSeuilAcceptees(): void
    {
        $member = $this->member($this->standard());
        $this->policy->assertCanBorrow($member, $this->copy(), 0, 499, $this->now);
        $this->addToAssertionCount(1);
    }

    public function testAdherentBloqueRefuse(): void
    {
        $member = $this->member($this->standard())->setBlockedUntil($this->now->modify('+2 days'));
        $this->assertRefused(E::MEMBER_BLOCKED, fn () => $this->policy->assertCanBorrow($member, $this->copy(), 0, 0, $this->now));
    }

    // ---------- Disponibilité de l'exemplaire ----------
    public function testExemplaireDejaEnPretRefuse(): void
    {
        $member = $this->member($this->standard());
        $this->assertRefused(E::COPY_UNAVAILABLE, fn () => $this->policy->assertCanBorrow($member, $this->copy(CopyStatus::ON_LOAN), 0, 0, $this->now));
    }

    public function testExemplairePerduOuAbimeRefuse(): void
    {
        $member = $this->member($this->standard());
        foreach ([CopyStatus::LOST, CopyStatus::DAMAGED, CopyStatus::WITHDRAWN, CopyStatus::IN_TRANSIT] as $status) {
            $this->assertRefused(E::COPY_UNAVAILABLE, fn () => $this->policy->assertCanBorrow($member, $this->copy($status), 0, 0, $this->now));
        }
    }

    public function testExemplaireMisDeCoteRefuseAUnAutreAdherent(): void
    {
        $member = $this->member($this->standard());
        $this->assertRefused(E::COPY_UNAVAILABLE, fn () => $this->policy->assertCanBorrow($member, $this->copy(CopyStatus::ON_HOLD), 0, 0, $this->now, false));
    }

    public function testExemplaireMisDeCoteAccepteAuBeneficiaire(): void
    {
        $member = $this->member($this->standard());
        $this->policy->assertCanBorrow($member, $this->copy(CopyStatus::ON_HOLD), 0, 0, $this->now, true);
        $this->addToAssertionCount(1);
    }

    // ---------- Prolongation ----------
    public function testProlongationRefuseSiQuelquUnAttend(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-12-10 18:00');
        $this->assertRefused(E::SOMEONE_WAITING, fn () => $this->policy->assertCanRenew($loan, true, $this->now));
    }

    public function testProlongationAccordeeEtEcheanceRepousseeDeLaFormule(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-12-10 18:00');
        $this->policy->assertCanRenew($loan, false, $this->now);
        $this->assertSame('2026-12-24', $this->policy->renewedDueDate($loan)->format('Y-m-d')); // +14 j (Standard)
    }

    public function testProlongationRefuseeQuandLePlafondEstAtteint(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-12-10 18:00', 1);
        $this->assertRefused(E::RENEWALS_EXHAUSTED, fn () => $this->policy->assertCanRenew($loan, false, $this->now));
    }

    public function testProlongationRefuseeSiLePretEstEnRetard(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-11-25 18:00');
        $this->assertRefused(E::LOAN_OVERDUE, fn () => $this->policy->assertCanRenew($loan, false, $this->now));
    }

    public function testProlongationRefuseeSiLePretEstDejaRendu(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-12-10 18:00', 0, '2026-11-30 10:00');
        $this->assertRefused(E::LOAN_CLOSED, fn () => $this->policy->assertCanRenew($loan, false, $this->now));
    }

    // ---------- Pénalités de retard ----------
    public function testRetourLeJourDeLEcheanceSansPenalite(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-12-01 18:00');
        $this->assertSame(0, $this->policy->latePenaltyCents($loan, new \DateTimeImmutable('2026-12-01 23:30')));
    }

    public function testRetourAvantLEcheanceSansPenalite(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-12-10 18:00');
        $this->assertSame(0, $this->policy->latePenaltyCents($loan, new \DateTimeImmutable('2026-12-05 09:00')));
    }

    public function testTroisJoursDeRetardStandardFontSoixanteCentimes(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-12-01 18:00');
        $this->assertSame(60, $this->policy->latePenaltyCents($loan, new \DateTimeImmutable('2026-12-04 09:00')));
    }

    public function testPenalitePlafonneeAuPrixDeRemplacement(): void
    {
        $loan = $this->loan($this->member($this->standard()), '2026-12-01 18:00', 0, null, 100);
        $this->assertSame(100, $this->policy->latePenaltyCents($loan, new \DateTimeImmutable('2026-12-11 09:00'))); // 10 j × 20 = 200 > 100
    }
}
