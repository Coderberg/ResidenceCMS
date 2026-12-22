<?php

declare(strict_types=1);

namespace App\Tests\Integration\Transformer;

use App\Entity\User;
use App\Transformer\UserTransformer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserTransformerTest extends KernelTestCase
{
    private const string TEST_PASSWORD = 'My.Test@password';

    public function testTransform(): void
    {
        [$transformer, $passwordHasher] = $this->getDependencies();

        $user = new User();
        $user->setPassword(self::TEST_PASSWORD);
        $this->assertSame(self::TEST_PASSWORD, $user->getPassword());

        $transformer->transform($user);
        $this->assertNotSame(self::TEST_PASSWORD, $user->getPassword());
        $this->assertTrue($passwordHasher->isPasswordValid($user, self::TEST_PASSWORD));
    }

    public function testTransformKeepsPasswordWhenEncodingIsDisabled(): void
    {
        [$transformer] = $this->getDependencies();

        $user = new User();
        $user->setPassword(self::TEST_PASSWORD);
        $transformer->transform($user);
        $hashedPassword = $user->getPassword();

        $transformer->transform($user, false);

        $this->assertSame($hashedPassword, $user->getPassword());
    }

    private function getDependencies(): array
    {
        self::bootKernel();
        $container = self::getContainer();

        return [
            $container->get(UserTransformer::class),
            $container->get(UserPasswordHasherInterface::class),
        ];
    }
}
