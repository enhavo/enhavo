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
use Enhavo\Bundle\ResourceBundle\Endpoint\Type\ResourceApiUpdateEndpointType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Validator\ConstraintViolation;

class ResourceApiUpdateEndpointTypeTest extends TestCase
{
    use ResourceApiTestTrait;

    private function createInstance(): ResourceApiUpdateEndpointType
    {
        return $this->enhance(new ResourceApiUpdateEndpointType($this->resourceManager, $this->classMetadataFactory));
    }

    public function testUpdate()
    {
        $resource = $this->givenResource(5, 'Old');
        $this->resourceManager->expects($this->once())->method('save')->with($this->identicalTo($resource));

        $request = $this->createRequest(['title' => 'New', 'id' => 99, 'secret' => 'hack'], ['id' => 5]);
        $data = new Data();
        $this->createInstance()->handleRequest(self::OPTIONS, $request, $data, new Context($request));

        $this->assertEquals('New', $resource->title);
        $this->assertEquals(5, $resource->id);
        $this->assertNull($resource->secret);
        $this->assertEquals(['id' => 5, 'title' => 'New'], $data['resource']);
    }

    public function testUpdateInvalid()
    {
        $this->givenResource(5, 'Old');
        $this->violations->add(new ConstraintViolation('Too long', null, [], null, 'title', 'x'));
        $this->resourceManager->expects($this->never())->method('save');

        $request = $this->createRequest(['title' => 'x'], ['id' => 5]);
        $data = new Data();
        $context = new Context($request);
        $this->createInstance()->handleRequest(self::OPTIONS, $request, $data, $context);

        $this->assertEquals(400, $context->getStatusCode());
        $this->assertEquals([['property' => 'title', 'message' => 'Too long']], $data['errors']);
    }

    public function testUpdateNotFound()
    {
        $this->givenResource(5, 'Old');
        $this->expectException(NotFoundHttpException::class);

        $request = $this->createRequest(['title' => 'x'], ['id' => 6]);
        $this->createInstance()->handleRequest(self::OPTIONS, $request, new Data(), new Context($request));
    }

    public function testDescribe()
    {
        $documentation = new Documentation();
        $this->createInstance()->describe(self::OPTIONS, $documentation->path('/foo/{id}/update'));
        $output = $documentation->getOutput();

        $post = $output['paths']['/foo/{id}/update']['post'];
        $this->assertEquals('id', $post['parameters'][0]['name']);
        $this->assertEquals('#/components/schemas/app.foo.endpoint.populate', $post['requestBody']['content']['application/json']['schema']['$ref']);
        $this->assertEquals('#/components/schemas/app.foo.endpoint', $post['responses']['200']['content']['application/json']['schema']['properties']['resource']['$ref']);
        $this->assertArrayHasKey('400', $post['responses']);
        $this->assertArrayHasKey('404', $post['responses']);
    }
}
