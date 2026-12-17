<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Input;

use Enhavo\Bundle\ResourceBundle\Input\Input;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Serializer\SerializerInterface;

class InputTest extends TestCase
{
    public function testViewDataRestrictedToFields()
    {
        $serializer = $this->createMock(TestSerializer::class);
        $serializer->expects($this->once())->method('normalize')
            ->with($this->isInstanceOf(InputTestResource::class), null, ['groups' => ['endpoint', 'endpoint.admin']])
            ->willReturn(['id' => 3]);

        // only the serializer is available: actions, tabs or metadata would fail without their managers
        $container = new Container();
        $container->set(SerializerInterface::class, $serializer);

        $input = new Input();
        $input->setContainer($container);
        $resolver = new OptionsResolver();
        $input->configureOptions($resolver);
        $input->setOptions($resolver->resolve(['resource' => 'app.foo']));

        $this->assertEquals(['resource' => ['id' => 3]], $input->getViewData(new InputTestResource(), ['fields' => ['resource']]));
    }
}

class InputTestResource
{
    public function getId(): int
    {
        return 3;
    }
}

abstract class TestSerializer implements SerializerInterface
{
    abstract public function normalize(mixed $data, ?string $format = null, array $context = []): mixed;
}
