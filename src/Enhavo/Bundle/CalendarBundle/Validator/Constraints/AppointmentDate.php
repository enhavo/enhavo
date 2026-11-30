<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\CalendarBundle\Validator\Constraints;

/*
 * Created by PhpStorm.
 * User: jhelbing
 * Date: 20.05.16
 * Time: 12:39
 */
use Symfony\Component\Validator\Constraint;

class AppointmentDate extends Constraint
{
    public $datesDoNotMatch = 'appointment.validator.error.dates';

    public function __construct(
        mixed $datesDoNotMatch = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);

        $this->datesDoNotMatch = $datesDoNotMatch ?? $this->datesDoNotMatch;
    }

    public function validatedBy(): string
    {
        return 'valid_appointment_date';
    }

    public function getTargets(): array|string
    {
        return self::CLASS_CONSTRAINT;
    }
}
