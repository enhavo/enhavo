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
use Enhavo\Bundle\ResourceBundle\Endpoint\Type\ResourceApiCreateEndpointType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolation;

class ResourceApiCreateEndpointTypeTest extends TestCase
{
    use ResourceApiTestTrait;

    private function createInstance(): ResourceApiCreateEndpointType
    {
        return $this->enhance(new ResourceApiCreateEndpointType($this->resourceManager, $this->classMetadataFactory));
    }

    public function testCreate()
    {
        $this->resourceManager->expects($this->once())->method('save')->with($this->isInstanceOf(ResourceApiFoo::class));

        $request = $this->createRequest(['title' => 'Hello', 'id' => 99, 'secret' => 'hack']);
        $data = new Data();
        $this->createInstance()->handleRequest(self::OPTIONS, $request, $data, new Context($request));

        $this->assertEquals('Hello', $this->resource->title);
        $this->assertNull($this->resource->id);
        $this->assertNull($this->resource->secret);
        $this->assertEquals(['id' => null, 'title' => 'Hello'], $data['resource']);
    }

    public function testCreateInvalid()
    {
        $this->violations->add(new ConstraintViolation('Too long', null, [], null, 'title', 'x'));
        $this->resourceManager->expects($this->never())->method('save');

        $request = $this->createRequest(['title' => 'x']);
        $data = new Data();
        $context = new Context($request);
        $this->createInstance()->handleRequest(self::OPTIONS, $request, $data, $context);

        $this->assertEquals(400, $context->getStatusCode());
        $this->assertEquals([['property' => 'title', 'message' => 'Too long']], $data['errors']);
        $this->assertArrayNotHasKey('resource', $data->normalize());
    }

    public function testCreateDenied()
    {
        $this->granted = false;
        $this->resourceManager->expects($this->never())->method('save');
        $this->expectException(AccessDeniedException::class);

        $request = $this->createRequest(['title' => 'x']);
        $this->createInstance()->handleRequest(['permission' => 'ROLE_FOO'] + self::OPTIONS, $request, new Data(), new Context($request));
    }

    public function testDescribe()
    {
        $documentation = new Documentation();
        $this->createInstance()->describe(self::OPTIONS, $documentation->path('/foo/create'));
        $output = $documentation->getOutput();

        $this->assertEquals([
            'id' => ['type' => 'integer', 'nullable' => true],
            'title' => ['type' => 'string', 'nullable' => true],
        ], $output['components']['schemas']['app.foo.endpoint']['properties']);
        $this->assertEquals([
            'title' => ['type' => 'string', 'nullable' => true],
        ], $output['components']['schemas']['app.foo.endpoint.populate']['properties']);

        $post = $output['paths']['/foo/create']['post'];
        $this->assertEquals(['app.foo'], $post['tags']);
        $this->assertEquals('#/components/schemas/app.foo.endpoint.populate', $post['requestBody']['content']['application/json']['schema']['$ref']);
        $this->assertEquals('#/components/schemas/app.foo.endpoint', $post['responses']['200']['content']['application/json']['schema']['properties']['resource']['$ref']);
        $this->assertArrayHasKey('400', $post['responses']);
        $this->assertArrayNotHasKey('403', $post['responses']);
        $this->assertArrayNotHasKey('404', $post['responses']);
    }
}
