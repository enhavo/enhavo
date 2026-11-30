<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FormBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

class HierarchyNotCircular extends Constraint
{
    /**
     * @var string
     */
    public $message = 'Hierarchy circle detected';

    public $parentProperty = 'parent';

    public function __construct(
        mixed $message = null,
        mixed $parentProperty = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);

        $this->message = $message ?? $this->message;
        $this->parentProperty = $parentProperty ?? $this->parentProperty;
    }

    /**
     * @return string
     */
    public function getTargets(): array|string
    {
        return self::CLASS_CONSTRAINT;
    }
}
