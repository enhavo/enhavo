<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Form\Describer;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\ResourceBundle\Form\Describer\ChoiceTypeDescriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class ChoiceTypeDescriberTest extends TestCase
{
    private function describe(array $options): array
    {
        $documentation = new Documentation();
        (new ChoiceTypeDescriber())->describe($options, new ChoiceType(), $documentation->components()->schema('Choice'));

        return $documentation->getOutput()['components']['schemas']['Choice'];
    }

    public function testChoicesWithPlaceholder()
    {
        $this->assertEquals(
            ['type' => ['string', 'null'], 'enum' => ['imprint', 'privacy', null]],
            $this->describe(['choices' => ['Imprint' => 'imprint', 'Privacy' => 'privacy'], 'placeholder' => 'Choose'])
        );
    }

    public function testChoicesWithoutPlaceholder()
    {
        $this->assertEquals(
            ['type' => 'string', 'enum' => ['1', '0']],
            $this->describe(['choices' => ['Yes' => '1', 'No' => '0'], 'placeholder' => null])
        );
    }

    public function testNoChoicesHasNoEnum()
    {
        $this->assertEquals(['type' => ['string', 'null']], $this->describe(['choices' => [], 'placeholder' => 'Choose']));
    }
}
