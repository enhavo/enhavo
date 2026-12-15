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

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\ApiBundle\Endpoint\Context;
use Enhavo\Bundle\ResourceBundle\Endpoint\Type\ResourceApiDeleteEndpointType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class ResourceApiDeleteEndpointTypeTest extends TestCase
{
    use ResourceApiTestTrait;

    private function createInstance(): ResourceApiDeleteEndpointType
    {
        return $this->enhance(new ResourceApiDeleteEndpointType($this->resourceManager, $this->classMetadataFactory));
    }

    public function testDelete()
    {
        $resource = $this->givenResource(5, 'Hello');
        $this->resourceManager->expects($this->once())->method('delete')->with($this->identicalTo($resource));

        $request = $this->createRequest([], ['id' => 5]);
        $data = new Data();
        $this->createInstance()->handleRequest(self::OPTIONS, $request, $data, new Context($request));

        $this->assertSame([], $data->normalize());
    }

    public function testDeleteNotFound()
    {
        $this->givenResource(5, 'Hello');
        $this->resourceManager->expects($this->never())->method('delete');
        $this->expectException(NotFoundHttpException::class);

        $request = $this->createRequest([], ['id' => 6]);
        $this->createInstance()->handleRequest(self::OPTIONS, $request, new Data(), new Context($request));
    }

    public function testDeleteDenied()
    {
        $this->givenResource(5, 'Hello');
        $this->granted = false;
        $this->resourceManager->expects($this->never())->method('delete');
        $this->expectException(AccessDeniedException::class);

        $request = $this->createRequest([], ['id' => 5]);
        $this->createInstance()->handleRequest(['permission' => 'ROLE_FOO'] + self::OPTIONS, $request, new Data(), new Context($request));
    }

    public function testDescribe()
    {
        $documentation = new Documentation();
        $this->createInstance()->describe(self::OPTIONS, $documentation->path('/foo/{id}/delete'));
        $output = $documentation->getOutput();

        $delete = $output['paths']['/foo/{id}/delete']['delete'];
        $this->assertEquals('id', $delete['parameters'][0]['name']);
        $this->assertArrayHasKey('200', $delete['responses']);
        $this->assertArrayHasKey('404', $delete['responses']);
        $this->assertArrayNotHasKey('components', $output);
    }
}
