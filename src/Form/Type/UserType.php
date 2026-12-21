<?php

declare(strict_types=1);
/**
 * Created by PhpStorm.
 * User: Valery Maslov
 * Date: 24.08.2018
 * Time: 10:07.
 */

namespace App\Form\Type;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<User>
 */
final class UserType extends AbstractType
{
    /**
     * {@inheritdoc}
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(
                'roles', ChoiceType::class, [
                    'choices' => [
                        'label.roles.admin' => 'ROLE_ADMIN',
                    ],
                    'expanded' => true,
                    'multiple' => true,
                    'label' => false,
                    'label_attr' => ['class' => 'switch-custom'],
                ]
            )
            ->add('username', null, [
                'label' => 'label.username',
            ])
            ->add('profile', ProfileType::class)
            ->add('email', null, [
                'label' => 'label.email',
            ])
            ->add(
                'email_verified', CheckboxType::class, [
                    'label' => 'label.email_verified',
                    'label_attr' => ['class' => 'switch-custom'],
                    'mapped' => false,
                    'required' => false,
                    'data' => null !== $options['data']->getEmailVerifiedAt(),
                ]
            )
            ->add('password', PasswordType::class, $this->getPasswordOptions($options));

        // Apply the password before validation, which also runs on POST_SUBMIT.
        $builder->addEventListener(FormEvents::SUBMIT, $this->applyPlainPassword(...));
    }

    private function applyPlainPassword(FormEvent $event): void
    {
        $user = $event->getData();
        if (!$user instanceof User) {
            return;
        }

        $password = $event->getForm()->get('password')->getData();
        if (\is_string($password) && '' !== $password) {
            $user->setPassword($password);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'require_password' => true,
        ]);
        $resolver->setAllowedTypes('require_password', 'bool');
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function getPasswordOptions(array $options): array
    {
        $requirePassword = (bool) $options['require_password'];

        $passwordOptions = [
            'label' => $requirePassword ? 'label.password' : 'label.new_password',
            'required' => $requirePassword,
            'mapped' => false,
            'empty_data' => '',
            'attr' => [
                'autocomplete' => 'new-password',
            ],
        ];

        if (!$requirePassword) {
            $passwordOptions['help'] = 'help.password_keep_current';
        }

        return $passwordOptions;
    }
}
