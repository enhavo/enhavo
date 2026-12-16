<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FormBundle\Tests\Form\Type;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\FormBundle\Form\Type\DateTimeType;
use Enhavo\Bundle\FormBundle\Form\Type\DateType;
use PHPUnit\Framework\TestCase;

class DateTypeDescribeTest extends TestCase
{
    public function testDateDescribesPatternAsDescription()
    {
        $type = new DateType([]);
        $documentation = new Documentation();
        $type->describe(['format' => 'dd.MM.yyyy'], $type, $documentation->components()->schema('Date'));

        $this->assertEquals(['type' => 'string', 'description' => 'Format: dd.MM.yyyy'], $documentation->getOutput()['components']['schemas']['Date']);
    }

    public function testDateTimeDescribesPatternAsDescription()
    {
        $type = new DateTimeType([]);
        $documentation = new Documentation();
        $type->describe(['format' => 'dd.MM.yyyy HH:mm'], $type, $documentation->components()->schema('DateTime'));

        $this->assertEquals(['type' => 'string', 'description' => 'Format: dd.MM.yyyy HH:mm'], $documentation->getOutput()['components']['schemas']['DateTime']);
    }
}
