<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Endpoint\Type;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Path;
use Enhavo\Bundle\ApiBundle\Endpoint\AbstractEndpointType;
use Enhavo\Bundle\ApiBundle\Endpoint\Context;
use Enhavo\Bundle\ResourceBundle\Authorization\Permission;
use Enhavo\Bundle\ResourceBundle\Grid\Grid;
use Enhavo\Bundle\ResourceBundle\Grid\GridFactory;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ResourceListEndpointType extends AbstractEndpointType
{
    protected ?OptionsResolver $resolver;

    public function __construct(
        private readonly GridFactory $gridFactory,
    ) {
    }

    public function handleRequest($options, Request $request, Data $data, Context $context): void
    {
        /** @var Grid $grid */
        $grid = $this->gridFactory->create($options['grid']);

        $this->denyAccessUnlessGranted($grid->getPermission($options['permission']));

        if ($request->isMethod(Request::METHOD_POST) && $this->hasAction($request)) {
            $grid->handleAction($request->getPayload()->get('action'), $request->getPayload()->all());
        }

        $context = $request->query->all();
        if ($request->isMethod(Request::METHOD_POST)) {
            foreach ($request->getPayload() as $key => $value) {
                $context[$key] = $value;
            }
        }

        $items = $grid->getItems($context);

        $data->add($items->normalize());
    }

    private function hasAction(Request $request): bool
    {
        try {
            $payload = $request->getPayload();

            return $payload->has('action');
        } catch (JsonException $exception) {
            return false;
        }
    }

    /**
     * The request body is the context the grid describes itself (e.g. filters, sorting, pagination)
     */
    public function describe($options, Path $path): void
    {
        /** @var Grid $grid */
        $grid = $this->gridFactory->create($options['grid']);

        $schemaName = preg_replace('/[^A-Za-z0-9._-]/', '_', $options['grid']).'.list';
        $components = $path->getDocumentation()->components();
        if (!$components->hasSchema($schemaName)) {
            $grid->describe($components->schema($schemaName));
        }

        $path->method('post')
            ->tags([$grid->getResourceName()])
            ->description('List resources, filtered, sorted and paginated by the request body')
            ->requestBody()
                ->content()
                    ->schema()->ref($components->ref($schemaName))->end()
                ->end()
            ->end()
            ->response('200')
                ->description('Items and meta data, e.g. page and count')
                ->content()
                    ->schema()
                        ->object()
                            ->property('items', 'array')->items()->object()->end()->end()->end()
                            ->property('meta', 'object')->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'permission' => Permission::INDEX,
        ]);

        $resolver->setRequired('grid');
    }

    public static function getName(): ?string
    {
        return 'resource_list';
    }
}
