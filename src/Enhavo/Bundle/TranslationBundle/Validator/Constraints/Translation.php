<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\TranslationBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

class Translation extends Constraint
{
    public $constraints = [];
    public $validateDefaultValue = false;

    public function __construct(
        array $constraints = [],
        bool $validateDefaultValue = false,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);

        $this->constraints = $constraints;
        $this->validateDefaultValue = $validateDefaultValue;
    }

    public function validatedBy(): string
    {
        return TranslationValidator::class;
    }

    public function getTargets(): array|string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
