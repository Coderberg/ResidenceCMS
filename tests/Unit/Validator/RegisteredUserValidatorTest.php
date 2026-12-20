<?php

declare(strict_types=1);

namespace App\Tests\Unit\Validator;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Validator\RegisteredUser;
use App\Validator\RegisteredUserValidator;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @extends ConstraintValidatorTestCase<RegisteredUserValidator>
 */
final class RegisteredUserValidatorTest extends ConstraintValidatorTestCase
{
    private UserRepository $userRepository;

    protected function createValidator(): RegisteredUserValidator
    {
        $this->userRepository = $this->createMock(UserRepository::class);

        return new RegisteredUserValidator($this->userRepository);
    }

    public function testNullIsValid(): void
    {
        $this->validator->validate(null, new RegisteredUser());

        $this->assertNoViolation();
    }

    public function testEmptyStringIsValid(): void
    {
        $this->validator->validate('', new RegisteredUser());

        $this->assertNoViolation();
    }

    public function testExistingUserIsValid(): void
    {
        $this->userRepository->method('findOneBy')->willReturn(new User());

        $this->validator->validate('admin@admin.com', new RegisteredUser());

        $this->assertNoViolation();
    }

    public function testUnknownUserAddsViolation(): void
    {
        $this->userRepository->method('findOneBy')->willReturn(null);
        $constraint = new RegisteredUser();

        $this->validator->validate('missing@example.com', $constraint);

        $this->buildViolation($constraint->message)->assertRaised();
    }
}
