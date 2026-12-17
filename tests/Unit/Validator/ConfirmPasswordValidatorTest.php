<?php

declare(strict_types=1);

namespace App\Tests\Unit\Validator;

use App\Validator\ConfirmPassword;
use App\Validator\ConfirmPasswordValidator;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @extends ConstraintValidatorTestCase<ConfirmPasswordValidator>
 */
final class ConfirmPasswordValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): ConfirmPasswordValidator
    {
        return new ConfirmPasswordValidator();
    }

    public function testNullIsValid(): void
    {
        $this->validator->validate(null, new ConfirmPassword());

        $this->assertNoViolation();
    }

    public function testEmptyStringIsValid(): void
    {
        $this->validator->validate('', new ConfirmPassword());

        $this->assertNoViolation();
    }

    public function testMatchingPasswordIsValid(): void
    {
        $this->setRoot($this->createPasswordForm('secret'));

        $this->validator->validate('secret', new ConfirmPassword());

        $this->assertNoViolation();
    }

    public function testMismatchAddsViolation(): void
    {
        $this->setRoot($this->createPasswordForm('secret'));

        $this->validator->validate('other', new ConfirmPassword());

        $this->buildViolation('password.mismatch')
            ->atPath('property.path.password_confirmation')
            ->assertRaised();
    }

    private function createPasswordForm(string $password): FormInterface
    {
        $passwordField = $this->createMock(FormInterface::class);
        $passwordField->method('getData')->willReturn($password);

        $form = $this->createMock(FormInterface::class);
        $form->method('get')->with('password')->willReturn($passwordField);

        return $form;
    }
}
