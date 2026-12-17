<?php

declare(strict_types=1);

namespace App\Service\User;

use App\Entity\User;
use App\Service\Admin\UserService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class PasswordService
{
    public function __construct(
        private UserService $service,
        private TokenStorageInterface $tokenStorage,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @throws \Exception
     */
    public function update(Request $request): void
    {
        $violations = $this->findViolations($request);

        if (\count($violations) > 0) {
            throw new \Exception($violations[0]->getMessage());
        }

        /** @var User $user * */
        $user = $this->tokenStorage->getToken()->getUser();
        $user->setPassword($request->request->getString('password1'));
        $this->service->update($user);
    }

    private function findViolations(Request $request): ConstraintViolationListInterface
    {
        $password1Value = $request->request->get('password1');
        $password2Value = $request->request->get('password2');

        $password1 = $this->validator->validate($password1Value, [
            new Assert\Length(min: 10),
        ]);

        $password2 = $this->validator->validate($password2Value, [
            new Assert\EqualTo(value: $password1Value, message: "Passwords Don't Match"),
        ]);

        return \count($password1) > 0 ? $password1 : $password2;
    }
}
