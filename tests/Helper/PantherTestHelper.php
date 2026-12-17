<?php

declare(strict_types=1);

namespace App\Tests\Helper;

use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Panther\Client as PantherClient;

trait PantherTestHelper
{
    public function login(PantherClient $client, string $username, string $password): Crawler
    {
        // Logged-in users are redirected away from /login, so clear any leftover session first.
        // Panther reuses one browser across tests; a failed earlier test can skip logout.
        $this->logout($client);

        $client->request('GET', '/en/login');
        $crawler = $client->waitFor('button.btn-primary');
        $form = $crawler->selectButton('Sign in')->form([
            'login_form[username]' => $username,
            'login_form[password]' => $password,
        ]);

        $client->submit($form);

        // Return a fresh crawler after navigation completes
        return $client->getCrawler();
    }

    public function logout(PantherClient $client): void
    {
        $client->request('GET', '/en/logout');
    }
}
