<?php

declare(strict_types=1);

namespace App\Utils;

use App\Entity\User;
use Symfony\Component\Form\FormInterface;

final class UserFormDataSelector
{
    /**
     * @param FormInterface<User> $form
     */
    public function getEmailVerified(FormInterface $form): bool
    {
        return (bool) $form->get('email_verified')->getNormData();
    }

    /**
     * @param FormInterface<User> $form
     */
    public function getEmailVerifiedAt(FormInterface $form): ?\DateTime
    {
        return $this->getEmailVerified($form)
            ? new \DateTime('now')
            : null;
    }

    /**
     * @param FormInterface<User> $form
     */
    public function getPlainPassword(FormInterface $form): ?string
    {
        $password = $form->get('password')->getData();

        if (!\is_string($password) || '' === $password) {
            return null;
        }

        return $password;
    }
}
