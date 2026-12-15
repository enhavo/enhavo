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
use Enhavo\Bundle\ResourceBundle\Endpoint\Type\ResourceApiReadEndpointType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class ResourceApiReadEndpointTypeTest extends TestCase
{
    use ResourceApiTestTrait;

    private function createInstance(): ResourceApiReadEndpointType
    {
        return $this->enhance(new ResourceApiReadEndpointType($this->resourceManager, $this->classMetadataFactory));
    }

    public function testRead()
    {
        $resource = $this->givenResource(5, 'Hello');
        $resource->secret = 'hidden';

        $request = $this->createRequest([], ['id' => 5]);
        $data = new Data();
        $this->createInstance()->handleRequest(self::OPTIONS, $request, $data, new Context($request));

        $this->assertEquals(['id' => 5, 'title' => 'Hello'], $data['resource']);
    }

    public function testReadNotFound()
    {
        $this->givenResource(5, 'Hello');
        $this->expectException(NotFoundHttpException::class);

        $request = $this->createRequest([], ['id' => 6]);
        $this->createInstance()->handleRequest(self::OPTIONS, $request, new Data(), new Context($request));
    }

    public function testReadDenied()
    {
        $this->givenResource(5, 'Hello');
        $this->granted = false;
        $this->expectException(AccessDeniedException::class);

        $request = $this->createRequest([], ['id' => 5]);
        $this->createInstance()->handleRequest(['permission' => 'ROLE_FOO'] + self::OPTIONS, $request, new Data(), new Context($request));
    }

    public function testDescribe()
    {
        $documentation = new Documentation();
        $this->createInstance()->describe(['permission' => 'ROLE_FOO'] + self::OPTIONS, $documentation->path('/foo/{id}'));
        $output = $documentation->getOutput();

        $get = $output['paths']['/foo/{id}']['get'];
        $this->assertEquals('id', $get['parameters'][0]['name']);
        $this->assertEquals('#/components/schemas/app.foo.endpoint', $get['responses']['200']['content']['application/json']['schema']['properties']['resource']['$ref']);
        $this->assertArrayHasKey('403', $get['responses']);
        $this->assertArrayHasKey('404', $get['responses']);
        $this->assertArrayNotHasKey('requestBody', $get);
        $this->assertArrayNotHasKey('app.foo.endpoint.populate', $output['components']['schemas']);
    }
}
