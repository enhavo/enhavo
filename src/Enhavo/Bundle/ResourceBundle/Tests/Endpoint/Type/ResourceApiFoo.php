<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Endpoint\Type;

use Symfony\Component\Serializer\Attribute\Groups;

class ResourceApiFoo
{
    #[Groups(['endpoint'])]
    public ?int $id = null;

    #[Groups(['endpoint', 'endpoint.populate'])]
    public ?string $title = null;

    public ?string $secret = null;
}
