<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SecurityTest extends WebTestCase
{
    /** @var list<int> */
    private array $userIds = [];

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');

        self::assertResponseRedirects('/login');
    }

    public function testMemberCannotAccessAdmin(): void
    {
        $client = static::createClient();
        $member = $this->createUser(['ROLE_MEMBER']);
        $client->loginUser($member);

        $client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testLibrarianCanLogInAndReachAdmin(): void
    {
        $client = static::createClient();
        $librarian = $this->createUser(['ROLE_LIBRARIAN']);
        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Se connecter')->form([
            '_username' => $librarian->getEmail(),
            '_password' => 'test-password',
        ]);

        $client->submit($form);

        self::assertResponseRedirects('/admin');
        $client->followRedirect();
        self::assertResponseRedirects();
        $client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testAdministratorInheritsLibrarianAccess(): void
    {
        $client = static::createClient();
        $admin = $this->createUser(['ROLE_ADMIN']);
        $client->loginUser($admin);

        $client->request('GET', '/admin');
        $client->followRedirect();

        self::assertResponseIsSuccessful();
    }

    public function testLogoutMenuLinkEndsAdminSession(): void
    {
        $client = static::createClient();
        $admin = $this->createUser(['ROLE_ADMIN']);
        $client->loginUser($admin);
        $crawler = $client->request('GET', '/admin');
        if ($client->getResponse()->isRedirect()) {
            $crawler = $client->followRedirect();
        }

        $logoutLink = $crawler->selectLink('Déconnexion');
        self::assertCount(1, $logoutLink);
        self::assertStringEndsWith('/logout', $logoutLink->link()->getUri());

        $client->click($logoutLink->link());
        self::assertResponseRedirects('/login');
        $client->followRedirect();
        $client->request('GET', '/admin');

        self::assertResponseRedirects('/login');
    }

    protected function tearDown(): void
    {
        if (self::$kernel instanceof \Symfony\Component\HttpKernel\KernelInterface) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            foreach ($this->userIds as $id) {
                $user = $entityManager->find(User::class, $id);
                if ($user instanceof User) {
                    $entityManager->remove($user);
                }
            }
            $entityManager->flush();
        }

        parent::tearDown();
    }

    /** @param list<string> $roles */
    private function createUser(array $roles): User
    {
        $container = static::getContainer();
        $user = (new User())
            ->setEmail(sprintf('security-%s-%s@example.test', strtolower($roles[0]), bin2hex(random_bytes(6))))
            ->setRoles($roles);
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, 'test-password'));

        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = $user->getId();

        return $user;
    }
}
