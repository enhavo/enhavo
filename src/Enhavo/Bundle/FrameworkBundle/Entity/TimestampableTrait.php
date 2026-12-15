<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Entity;

trait TimestampableTrait
{
    public ?\DateTime $createdAt = null;

    public ?\DateTime $updatedAt = null;
}
