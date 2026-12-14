<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\UserBundle\Model;

use Enhavo\Bundle\FrameworkBundle\Model\Timestampable;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface as BaseUserInterface;

/**
 * @author gseidel
 */
interface UserInterface extends BaseUserInterface, GroupableInterface, PasswordAuthenticatedUserInterface, Timestampable
{
    public const ROLE_DEFAULT = 'ROLE_USER';
    public const ROLE_SUPER_ADMIN = 'ROLE_SUPER_ADMIN';
    public const ROLE_ADMIN = 'ROLE_ADMIN';

    public function getUserIdentifier(): string;

    public function setUserIdentifier(string $userIdentifier): void;

    public ?string $username { get; set; }
    public ?string $email { get; set; }
    public ?string $plainPassword { get; set; }
    public function setPassword(?string $password);

    public function isSuperAdmin();

    public function setEnabled(bool $enabled);

    public function isEnabled(): bool;

    public function setSuperAdmin(bool $superAdmin);

    public ?string $confirmationToken { get; set; }
    public ?\DateTime $passwordRequestedAt { get; set; }
    public function isPasswordRequestNonExpired($ttl);

    public ?\DateTime $lastLogin { get; set; }
    public function hasRole(?string $role);

    public function setRoles(array $roles);

    public function addRole(?string $role);

    public function removeRole(?string $role);

    public bool $verified { get; set; }
    public function getFailedLoginAttempts(): int;

    public function setFailedLoginAttempts(int $failedLoginAttempts): void;

    public ?\DateTime $lastFailedLoginAttempt { get; set; }
    public ?\DateTime $passwordUpdatedAt { get; set; }
}
