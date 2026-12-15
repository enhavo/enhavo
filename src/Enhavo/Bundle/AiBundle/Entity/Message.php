<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Entity;

use Enhavo\Bundle\AiBundle\Model\MessageInterface;
use Enhavo\Bundle\AiBundle\Model\SessionInterface;
use Enhavo\Bundle\ResourceBundle\Entity\IdentifiableTrait;
use Enhavo\Bundle\ResourceBundle\Entity\TimestampableTrait;

class Message implements MessageInterface
{
    use IdentifiableTrait;
    use TimestampableTrait;

    public ?SessionInterface $session = null;

    public ?string $role = null;

    public ?string $content = null;

    public ?string $reasoning = null;

    public ?string $model = null;
}
