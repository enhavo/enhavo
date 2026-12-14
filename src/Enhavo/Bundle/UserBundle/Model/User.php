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

use Doctrine\Common\Collections\ArrayCollection;
use Enhavo\Bundle\FrameworkBundle\Entity\TimestampableTrait;

class User implements UserInterface, ApiTokenAwareInterface, TwoFactorInterface
{
    use TimestampableTrait;

    private ?int $id = null;
    private string $userIdentifier;
    public ?string $firstName = null;
    public ?string $lastName = null;
    private bool $enabled = true;
    public bool $verified = false;
    public ?string $username = null;
    public ?string $email = null;
    private ?string $password = null;
    public ?string $plainPassword = null;
    public ?\DateTime $lastLogin = null;
    public ?string $confirmationToken = null;
    public ?\DateTime $passwordRequestedAt = null;
    public ?\DateTime $lastFailedLoginAttempt = null;
    public bool $apiAccess = false;
    public ?string $apiToken = null;
    public ?\DateTime $apiTokenCreatedAt = null;

    /** @var GroupInterface[] */
    private $groups;

    /** @var string[] */
    private array $roles = [];

    private ?int $failedLoginAttempts = null;
    public ?\DateTime $passwordUpdatedAt = null;
    public ?string $twoFactorMethod = null;
    public ?string $twoFactorRecoveryCode = null;
    public mixed $twoFactorSecretData = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->groups = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserIdentifier(): string
    {
        return $this->userIdentifier;
    }

    public function setUserIdentifier(string $userIdentifier): void
    {
        $this->userIdentifier = $userIdentifier;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(static::ROLE_ADMIN);
    }

    public function setAdmin($boolean)
    {
        if (true === $boolean) {
            $this->addRole(static::ROLE_ADMIN);
        } else {
            $this->removeRole(static::ROLE_ADMIN);
        }
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(static::ROLE_SUPER_ADMIN);
    }

    public function setSuperAdmin(bool $superAdmin)
    {
        if ($superAdmin) {
            $this->addRole(static::ROLE_SUPER_ADMIN);
        } else {
            $this->removeRole(static::ROLE_SUPER_ADMIN);
        }
    }

    public function getGroupNames(): array
    {
        $names = [];
        foreach ($this->groups->getValues() as $group) {
            $names[] = $group->name;
        }

        return $names;
    }

    public function addGroup(GroupInterface $group)
    {
        if (!$this->getGroups()->contains($group)) {
            $this->getGroups()->add($group);
        }
    }

    public function removeGroup(GroupInterface $group)
    {
        if ($this->getGroups()->contains($group)) {
            $this->getGroups()->removeElement($group);
        }
    }

    public function addRole($role)
    {
        $role = strtoupper($role);

        if (!in_array($role, $this->roles, true)) {
            $this->roles[] = $role;
        }
    }

    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;

        foreach ($this->getGroups()->getValues() as $group) {
            $roles = array_merge($roles, $group->roles);
        }

        // we need to make sure to have at least one role
        $roles[] = static::ROLE_DEFAULT;

        return array_unique($roles);
    }

    public function hasRole($role): bool
    {
        return in_array(strtoupper($role), $this->getRoles(), true);
    }

    public function isEnabled(): bool
    {
        return true === $this->enabled;
    }

    public function removeRole($role)
    {
        if (false !== $key = array_search(strtoupper($role), $this->roles, true)) {
            unset($this->roles[$key]);
            $this->roles = array_values($this->roles);
        }
    }

    public function isPasswordRequestNonExpired($ttl): bool
    {
        return $this->passwordRequestedAt instanceof \DateTime
               && $this->passwordRequestedAt->getTimestamp() + $ttl > time();
    }

    public function setRoles(array $roles)
    {
        $this->roles = [];

        foreach ($roles as $role) {
            $this->addRole($role);
        }
    }

    public function getGroups()
    {
        return $this->groups;
    }

    public function hasGroup($name)
    {
        return in_array($name, $this->getGroupNames());
    }

    public function __toString()
    {
        return (string) ($this->email ?? $this->username);
    }

    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): void
    {
        $this->password = $password;
    }

    public function getFailedLoginAttempts(): int
    {
        return $this->failedLoginAttempts ?? 0;
    }

    public function setFailedLoginAttempts(int $failedLoginAttempts): void
    {
        $this->failedLoginAttempts = $failedLoginAttempts;
    }
}
