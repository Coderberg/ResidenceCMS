<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Entity\Settings;
use App\Entity\User;
use App\Repository\SettingsRepository;
use App\Security\Voter\UserVoter;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class UserVoterTest extends KernelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $backup = $entityManager->getRepository(Settings::class)->findOneBy(['setting_name' => 'allow_html_backup']);
        if ($backup instanceof Settings) {
            $backup->setSettingName('allow_html');
            $entityManager->flush();
            $entityManager->clear();
        }
        self::ensureKernelShutdown();
    }

    public function testAnonymousUserCannotUseHtml(): void
    {
        $voter = $this->voter();
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn(null);

        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, null, [UserVoter::USE_HTML]));
    }

    public function testAdminCanUseHtml(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_ADMIN']);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->voter()->vote($this->tokenFor($user), null, [UserVoter::USE_HTML]));
    }

    public function testUserCanUseHtmlWhenSettingEnabled(): void
    {
        $this->setAllowHtml('1');
        $user = new User();
        $user->setRoles(['ROLE_USER']);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->voter()->vote($this->tokenFor($user), null, [UserVoter::USE_HTML]));
    }

    public function testUserCannotUseHtmlWhenSettingDisabled(): void
    {
        $this->setAllowHtml('0');
        $user = new User();
        $user->setRoles(['ROLE_USER']);

        $result = $this->voter()->vote($this->tokenFor($user), null, [UserVoter::USE_HTML]);
        $this->setAllowHtml('1');

        $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    public function testUserCannotUseHtmlWhenSettingMissing(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $setting = $entityManager->getRepository(Settings::class)->findOneBy(['setting_name' => 'allow_html']);
        $this->assertInstanceOf(Settings::class, $setting);
        $setting->setSettingName('allow_html_backup');
        $entityManager->flush();
        $entityManager->clear();

        try {
            $user = new User();
            $user->setRoles(['ROLE_USER']);
            $result = $this->voter()->vote($this->tokenFor($user), null, [UserVoter::USE_HTML]);
            $this->assertSame(VoterInterface::ACCESS_DENIED, $result);
        } finally {
            $entityManager = self::getContainer()->get('doctrine')->getManager();
            $setting = $entityManager->getRepository(Settings::class)->findOneBy(['setting_name' => 'allow_html_backup']);
            if ($setting instanceof Settings) {
                $setting->setSettingName('allow_html');
                $entityManager->flush();
            }
        }
    }

    public function testUnsupportedAttributeIsIgnored(): void
    {
        $token = $this->tokenFor(new User());

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter()->vote($token, null, ['OTHER']));
    }

    public function testUnexpectedAttributeThrows(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_USER']);
        $method = new \ReflectionMethod(UserVoter::class, 'voteOnAttribute');

        $this->expectException(\LogicException::class);
        $method->invoke($this->voter(), 'OTHER', null, $this->tokenFor($user), null);
    }

    private function voter(): UserVoter
    {
        self::bootKernel();

        return self::getContainer()->get(UserVoter::class);
    }

    private function setAllowHtml(string $value): void
    {
        self::bootKernel();
        $repository = self::getContainer()->get('doctrine')->getRepository(Settings::class);
        $this->assertInstanceOf(SettingsRepository::class, $repository);
        $repository->updateSetting('allow_html', $value);
        self::getContainer()->get('doctrine')->getManager()->clear();
    }

    private function tokenFor(User $user): TokenInterface
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
