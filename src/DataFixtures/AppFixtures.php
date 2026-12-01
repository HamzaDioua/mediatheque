<?php

namespace App\DataFixtures;

use App\Entity\Contribution;
use App\Entity\Contributor;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\MembershipPlan;
use App\Entity\Penalty;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\User;
use App\Entity\Work;
use App\Enum\ContributionRole;
use App\Enum\CopyStatus;
use App\Enum\Medium;
use App\Enum\PenaltyReason;
use App\Enum\PenaltyStatus;
use App\Enum\ReservationStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Faker\Generator;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration déterministes (graine fixe) : 3 sites, 3 formules,
 * ~180 éditions, ~400 exemplaires, 60 adhérents, prêts passés / en cours / en retard,
 * pénalités, réservations en file d'attente.
 * Comptes de test (mot de passe « password ») :
 *   admin@mediatheque.test, bibliothecaire@mediatheque.test, adherent@mediatheque.test
 */
class AppFixtures extends Fixture
{
    private Generator $faker;
    private \DateTimeImmutable $now;

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        mt_srand(42);
        $this->faker = Factory::create('fr_FR');
        $this->faker->seed(42);
        $this->now = new \DateTimeImmutable('now');

        // ---- Sites ----
        $sites = [];
        foreach ([['Médiathèque Centrale', '12 place de la République'], ['Annexe Nord', '4 rue des Tilleuls'], ['Annexe Sud', '27 avenue du Port']] as [$n, $a]) {
            $s = (new Site())->setName($n)->setAddress($a);
            $manager->persist($s);
            $sites[] = $s;
        }

        // ---- Formules d'abonnement (voir docs/DECISIONS.md) ----
        $plans = [];
        foreach ([
            ['Découverte', 3, 14, 1, 7, 2, 10, 1500],
            ['Standard', 6, 21, 1, 14, 4, 20, 3000],
            ['Premium', 10, 28, 2, 14, 6, 20, 5000],
        ] as [$name, $maxLoans, $loanDays, $maxRen, $renDays, $maxRes, $daily, $fee]) {
            $p = (new MembershipPlan())->setName($name)->setMaxLoans($maxLoans)->setLoanDays($loanDays)
                ->setMaxRenewals($maxRen)->setRenewalDays($renDays)->setMaxReservations($maxRes)
                ->setDailyPenaltyCents($daily)->setAnnualFeeCents($fee);
            $manager->persist($p);
            $plans[] = $p;
        }

        // ---- Contributeurs ----
        $contributors = [];
        for ($i = 0; $i < 60; ++$i) {
            $c = (new Contributor())->setName($this->faker->firstName().' '.$this->faker->lastName());
            $manager->persist($c);
            $contributors[] = $c;
        }

        // ---- Œuvres, éditions, exemplaires ----
        $mascNouns = ['voyageur', 'jardin', 'silence', 'phare', 'secret', 'royaume', 'horizon', 'carnet', 'orage', 'chemin', 'cirque', 'hiver', 'navire', 'désert'];
        $mascAdj = ['perdu', 'immobile', 'dernier', 'étrange', 'lointain', 'oublié', 'brisé', 'secret'];
        $femNouns = ['maison', 'rivière', 'forêt', 'île', 'lettre', 'tempête', 'bibliothèque', 'montagne', 'saison', 'ville'];
        $femAdj = ['perdue', 'immobile', 'dernière', 'étrange', 'lointaine', 'oubliée', 'brisée', 'secrète'];
        $bookPublishers = ['Éditions du Phare', 'Gallimard Jeunesse', 'Les Belles Pages', 'Atelier Nord'];
        $comicPublishers = ['Bulle Éditions', 'Delcourt Sud', 'Case Vide'];
        $dvdPublishers = ['Studio Horizon', 'Films du Large', 'Cinéma Libre'];

        $editions = [];
        $copies = [];
        $copiesByEdition = [];
        $usedTitles = [];
        $isbnCounter = 0;
        $copyCounter = 0;

        for ($w = 0; $w < 120; ++$w) {
            for ($try = 0; $try < 10; ++$try) {
                if (mt_rand(0, 1)) {
                    $noun = $this->pick($mascNouns);
                    $article = preg_match('/^[aeiouéh]/u', $noun) ? "L'" : 'Le ';
                    $title = $article.$noun.' '.$this->pick($mascAdj);
                } else {
                    $noun = $this->pick($femNouns);
                    $article = preg_match('/^[aeiouéh]/u', $noun) ? "L'" : 'La ';
                    $title = $article.$noun.' '.$this->pick($femAdj);
                }
                if (!isset($usedTitles[$title])) {
                    break;
                }
            }
            $usedTitles[$title] = true;

            $work = (new Work())->setTitle($title)->setFirstPublicationYear(mt_rand(1960, 2020));
            $manager->persist($work);

            $r = mt_rand(1, 10);
            $medium = $r <= 6 ? Medium::BOOK : ($r <= 8 ? Medium::COMIC : Medium::DVD);

            $editionCount = mt_rand(1, 10) <= 4 ? 2 : 1;
            for ($e = 0; $e < $editionCount; ++$e) {
                $edition = (new Edition())->setWork($work)->setTitle($title)->setLanguage('fr')->setMedium($medium)
                    ->setPublicationYear(mt_rand(max(1985, $work->getFirstPublicationYear()), 2025))
                    ->setPublisher($this->pick(match ($medium) {
                        Medium::BOOK => $bookPublishers,
                        Medium::COMIC => $comicPublishers,
                        Medium::DVD => $dvdPublishers,
                    }))
                    ->setReplacementPriceCents(intdiv(mt_rand(1200, 2400), 50) * 50);
                if (Medium::DVD !== $medium) {
                    $base = '9782'.str_pad((string) (100000 + $isbnCounter * 7), 8, '0', STR_PAD_LEFT);
                    ++$isbnCounter;
                    $edition->setIsbn($base.$this->isbn13Check($base));
                }
                $manager->persist($edition);

                // Contributeurs
                $roles = match ($medium) {
                    Medium::BOOK => [ContributionRole::AUTHOR],
                    Medium::COMIC => [ContributionRole::AUTHOR, ContributionRole::ILLUSTRATOR],
                    Medium::DVD => [ContributionRole::DIRECTOR, ContributionRole::ACTOR, ContributionRole::ACTOR],
                };
                foreach ($roles as $pos => $role) {
                    $contribution = (new Contribution())->setEdition($edition)->setContributor($this->pick($contributors))
                        ->setRole($role)->setSortOrder($pos);
                    $manager->persist($contribution);
                }

                // Exemplaires
                $c = mt_rand(1, 10);
                $nbCopies = $c <= 4 ? 1 : ($c <= 7 ? 2 : ($c <= 9 ? 3 : 4));
                $editionKey = count($editions);
                $editions[] = $edition;
                for ($k = 0; $k < $nbCopies; ++$k) {
                    $site = $this->pick($sites);
                    $copy = (new Copy())->setEdition($edition)->setHomeSite($site)->setCurrentSite($site)
                        ->setBarcode(sprintf('MED-%06d', ++$copyCounter))->setStatus(CopyStatus::AVAILABLE);
                    $manager->persist($copy);
                    $copies[] = $copy;
                    $copiesByEdition[$editionKey][] = $copy;
                }
            }
        }

        // ---- Adhérents et comptes ----
        $members = [];
        $planOf = [];
        for ($i = 0; $i < 60; ++$i) {
            $r = mt_rand(1, 10);
            $plan = $plans[$r <= 3 ? 0 : ($r <= 8 ? 1 : 2)];
            $expired = $i >= 58;
            $start = $expired ? $this->now->modify('-400 days') : $this->now->modify(sprintf('-%d days', mt_rand(30, 330)));
            $m = (new Member())->setMemberNumber(sprintf('M%05d', 1000 + $i))
                ->setFirstName($this->faker->firstName())->setLastName($this->faker->lastName())
                ->setPlan($plan)->setHomeSite($this->pick($sites))
                ->setSubscriptionStart($start)->setSubscriptionEnd($start->modify('+1 year'));
            $manager->persist($m);
            $members[] = $m;
            $planOf[$i] = $plan;
        }

        foreach ([
            ['admin@mediatheque.test', ['ROLE_ADMIN']],
            ['bibliothecaire@mediatheque.test', ['ROLE_LIBRARIAN']],
            ['adherent@mediatheque.test', []],
        ] as $idx => [$email, $roles]) {
            $u = (new User())->setEmail($email)->setRoles($roles);
            $u->setPassword($this->hasher->hashPassword($u, 'password'));
            $manager->persist($u);
            if (2 === $idx) {
                $members[0]->setUser($u);
            }
        }

        // ---- Fabrique de prêts ----
        $loans = [];
        $openCount = array_fill(0, count($members), 0);
        $usedCopies = [];

        $makeLoan = function (int $mi, Copy $copy, int $daysAgo, ?int $returnAfterDays) use ($manager, $members, $planOf, $sites, &$loans): Loan {
            $plan = $planOf[$mi];
            $loanedAt = $this->now->modify(sprintf('-%d days', $daysAgo))->setTime(mt_rand(9, 18), mt_rand(0, 59));
            $loan = (new Loan())->setCopy($copy)->setMember($members[$mi])->setCheckoutSite($copy->getHomeSite())
                ->setLoanedAt($loanedAt)->setDueAt($loanedAt->modify(sprintf('+%d days', $plan->getLoanDays())));
            if (null !== $returnAfterDays) {
                $loan->setReturnedAt($loanedAt->modify(sprintf('+%d days', $returnAfterDays)))->setReturnSite($this->pick($sites));
            }
            $manager->persist($loan);
            $loans[] = $loan;

            return $loan;
        };

        // Prêts passés (rendus), avec pénalités de retard
        for ($i = 0; $i < 170; ++$i) {
            $mi = mt_rand(0, count($members) - 1);
            $copy = $this->pick($copies);
            $plan = $planOf[$mi];
            $days = mt_rand(3, $plan->getLoanDays() + 9);
            $loan = $makeLoan($mi, $copy, mt_rand(45, 330), $days);
            $late = $days - $plan->getLoanDays();
            if ($late > 0) {
                $amount = min($late * $plan->getDailyPenaltyCents(), $copy->getEdition()->getReplacementPriceCents());
                $p = (new Penalty())->setMember($members[$mi])->setLoan($loan)->setAmountCents($amount)
                    ->setReason(PenaltyReason::LATE)->setStatus(mt_rand(1, 10) <= 9 ? PenaltyStatus::PAID : PenaltyStatus::WAIVED)
                    ->setCreatedAt($loan->getReturnedAt());
                $manager->persist($p);
            }
        }

        // Exemplaires spéciaux : perdu, abîmé, retiré
        $free = $copies;
        shuffle($free);
        [$lost, $damaged, $withdrawn] = [array_pop($free), array_pop($free), array_pop($free)];
        $usedCopies[spl_object_id($lost)] = $usedCopies[spl_object_id($damaged)] = $usedCopies[spl_object_id($withdrawn)] = true;
        $damaged->setStatus(CopyStatus::DAMAGED);
        $withdrawn->setStatus(CopyStatus::WITHDRAWN);
        $lost->setStatus(CopyStatus::LOST);

        // Adhérent n°5 : a perdu un exemplaire => pénalité LOST impayée => bloqué
        $lostLoan = $makeLoan(5, $lost, 60, 55);
        $manager->persist((new Penalty())->setMember($members[5])->setLoan($lostLoan)
            ->setAmountCents($lost->getEdition()->getReplacementPriceCents())->setReason(PenaltyReason::LOST)
            ->setStatus(PenaltyStatus::DUE)->setCreatedAt($this->now->modify('-5 days')));
        // Adhérent n°6 : 2,00 € de retard impayés (sous le seuil de 5,00 €)
        $manager->persist((new Penalty())->setMember($members[6])->setAmountCents(200)->setReason(PenaltyReason::LATE)
            ->setStatus(PenaltyStatus::DUE)->setCreatedAt($this->now->modify('-3 days')));

        // Prêts en cours (normaux, bientôt à échéance, en retard)
        $scenarios = array_merge(array_fill(0, 55, 'normal'), array_fill(0, 5, 'soon'), array_fill(0, 12, 'overdue'));
        foreach ($scenarios as $scenario) {
            for ($attempt = 0; $attempt < 50; ++$attempt) {
                $copy = $this->pick($copies);
                $mi = mt_rand(0, 57); // hors abonnements expirés
                if (isset($usedCopies[spl_object_id($copy)]) || $openCount[$mi] >= $planOf[$mi]->getMaxLoans() || in_array($mi, [5], true)) {
                    continue;
                }
                $plan = $planOf[$mi];
                $daysAgo = match ($scenario) {
                    'normal' => mt_rand(1, max(1, $plan->getLoanDays() - 4)),
                    'soon' => $plan->getLoanDays() - mt_rand(0, 2),
                    'overdue' => $plan->getLoanDays() + mt_rand(3, 20),
                };
                $loan = $makeLoan($mi, $copy, $daysAgo, null);
                if ('normal' === $scenario && $plan->getMaxRenewals() >= 1 && mt_rand(1, 10) <= 2) {
                    $loan->setRenewalsCount(1)->setDueAt($loan->getDueAt()->modify(sprintf('+%d days', $plan->getRenewalDays())));
                }
                $copy->setStatus(CopyStatus::ON_LOAN);
                $usedCopies[spl_object_id($copy)] = true;
                ++$openCount[$mi];
                break;
            }
        }

        // Réservations en file d'attente sur des éditions dont tous les exemplaires sont sortis
        $resCount = array_fill(0, count($members), 0);
        $waitingEditions = 0;
        foreach ($editions as $key => $edition) {
            if ($waitingEditions >= 6) {
                break;
            }
            $all = $copiesByEdition[$key];
            $allOut = array_reduce($all, fn (bool $c, Copy $x) => $c && CopyStatus::ON_LOAN === $x->getStatus(), true);
            if (!$allOut) {
                continue;
            }
            $borrowers = [];
            foreach ($loans as $l) {
                if (null === $l->getReturnedAt() && $l->getCopy()->getEdition() === $edition) {
                    $borrowers[$l->getMember()->getMemberNumber()] = true;
                }
            }
            $queued = 0;
            for ($attempt = 0; $attempt < 60 && $queued < 2; ++$attempt) {
                $mi = mt_rand(0, 57);
                $m = $members[$mi];
                if (isset($borrowers[$m->getMemberNumber()]) || $resCount[$mi] >= $planOf[$mi]->getMaxReservations() || 5 === $mi) {
                    continue;
                }
                $borrowers[$m->getMemberNumber()] = true;
                ++$resCount[$mi];
                $manager->persist((new Reservation())->setMember($m)->setEdition($edition)->setPickupSite($m->getHomeSite())
                    ->setCreatedAt($this->now->modify(sprintf('-%d days', 5 - $queued * 2))->setTime(10 + $queued, 0))
                    ->setStatus(ReservationStatus::WAITING));
                ++$queued;
            }
            if ($queued > 0) {
                ++$waitingEditions;
            }
        }

        // Une réservation prête à retirer (exemplaire mis de côté 5 jours)
        foreach ($copies as $copy) {
            if (CopyStatus::AVAILABLE === $copy->getStatus() && !isset($usedCopies[spl_object_id($copy)])) {
                $mi = 20;
                $readyAt = $this->now->modify('-1 day');
                $copy->setStatus(CopyStatus::ON_HOLD);
                $manager->persist((new Reservation())->setMember($members[$mi])->setEdition($copy->getEdition())
                    ->setPickupSite($copy->getCurrentSite())->setCreatedAt($this->now->modify('-4 days'))
                    ->setStatus(ReservationStatus::READY)->setReadyAt($readyAt)->setHoldExpiresAt($readyAt->modify('+5 days'))
                    ->setAssignedCopy($copy));
                break;
            }
        }

        $manager->flush();
    }

    /** @template T @param list<T> $items @return T */
    private function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }

    private function isbn13Check(string $first12): int
    {
        $sum = 0;
        foreach (str_split($first12) as $i => $d) {
            $sum += (int) $d * (0 === $i % 2 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }
}
