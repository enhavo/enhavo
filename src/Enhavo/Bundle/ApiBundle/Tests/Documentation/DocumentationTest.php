<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ApiBundle\Tests\Documentation;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Method;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Property;
use PHPUnit\Framework\TestCase;

class DocumentationTest extends TestCase
{
    public function testParameters()
    {
        $documentation = new Documentation();

        $documentation
            ->version('3.1.2')
            ->path('/test/url')->end();

        $output = $documentation->getOutput();

        $this->assertEquals('3.1.2', $output['openapi']);
        $this->assertArrayHasKey('/test/url', $output['paths']);
    }

    public function testContent()
    {
        $documentation = new Documentation();

        $documentation
            ->path('/test/url')
                ->method(Method::POST)
                    ->response(200)
                        ->description('success')
                        ->content()
                            ->schema()
                                ->object()
                                    ->property('test', Property::STRING)->end()
                                    ->property('children', Property::OBJECT)
                                        ->property('size', Property::INTEGER)->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;

        $output = $documentation->getOutput();

        $this->assertEquals([
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'test' => [
                        'type' => 'string',
                    ],
                    'children' => [
                        'type' => 'object',
                        'properties' => [
                            'size' => [
                                'type' => 'integer',
                            ],
                        ],
                    ],
                ],
            ],
        ], $output['paths']['/test/url']['post']['responses'][200]['content']['application/json']);
    }

    public function testInfo()
    {
        $documentation = new Documentation();

        $documentation = $documentation
            ->info()
                ->title('This is a title')
                ->description('This is a description')
                ->version('This is a version')
            ->end();

        $output = $documentation->getOutput();

        $this->assertEquals('This is a title', $output['info']['title']);
        $this->assertEquals('This is a description', $output['info']['description']);
        $this->assertEquals('This is a version', $output['info']['version']);
    }

    public function testNullableIsTypeUnion()
    {
        $documentation = new Documentation();
        $object = $documentation->components()->schema('Foo')->object();
        $object->property('enumFirst', 'string')->enum(['a', 'b'])->nullable();
        $object->property('nullableFirst', 'string')->nullable()->enum(['a']);
        $object->property('notNullable', 'integer')->nullable()->nullable(false);
        $object->property('child', 'object')->nullable();

        $properties = $documentation->getOutput()['components']['schemas']['Foo']['properties'];

        $this->assertEquals(['type' => ['string', 'null'], 'enum' => ['a', 'b', null]], $properties['enumFirst']);
        $this->assertEquals(['type' => ['string', 'null'], 'enum' => ['a', null]], $properties['nullableFirst']);
        $this->assertEquals(['type' => 'integer'], $properties['notNullable']);
        $this->assertEquals(['type' => ['object', 'null']], $properties['child']);
        $this->assertStringNotContainsString('"nullable":', json_encode($properties));
    }

    public function testStringKeywords()
    {
        $documentation = new Documentation();
        $documentation->components()->schema('Foo')->string()
            ->const('text')
            ->contentMediaType('text/html')
            ->contentEncoding('base64')
            ->example('<p>Hello</p>');

        $this->assertEquals([
            'type' => 'string',
            'const' => 'text',
            'contentMediaType' => 'text/html',
            'contentEncoding' => 'base64',
            'examples' => ['<p>Hello</p>'],
        ], $documentation->getOutput()['components']['schemas']['Foo']);
    }

    public function testSchemaRef()
    {
        $this->assertEquals('#/components/schemas/Foo', (new Documentation())->components()->ref('Foo'));
        $this->assertEquals('#/$defs/Foo', (new Documentation('#/$defs/'))->components()->ref('Foo'));
    }

    public function testEmptySchemasAreJsonObjects()
    {
        $documentation = new Documentation();
        $documentation->components()->schema('Empty');
        $object = $documentation->components()->schema('Foo')->object();
        $object->property('any', 'schema');
        $object->property('list', 'array')->items();
        $documentation->path('/test')->method(Method::GET)->response(200)->description('ok')->content()->schema();

        $json = json_encode($documentation->getOutput());

        $this->assertStringContainsString('"Empty":{}', $json);
        $this->assertStringContainsString('"any":{}', $json);
        $this->assertStringContainsString('"items":{}', $json);
        $this->assertStringContainsString('"schema":{}', $json);
    }
}
