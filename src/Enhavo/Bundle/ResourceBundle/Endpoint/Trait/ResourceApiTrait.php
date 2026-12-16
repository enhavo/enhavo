<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Endpoint\Trait;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Method;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Path;
use Enhavo\Bundle\ApiBundle\Endpoint\Context;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;


trait ResourceApiTrait
{
    private function denyAccessUnlessPermitted(array $options, ?object $resource = null): void
    {
        if (null !== $options['permission']) {
            $this->denyAccessUnlessGranted($options['permission'], $resource);
        }
    }

    private function findResource(array $options, Request $request): object
    {
        $resource = $this->resourceManager->getRepository($options['resource'])->find($request->attributes->get('id'));
        if (null === $resource) {
            throw $this->createNotFoundException();
        }

        return $resource;
    }

    /**
     * Writes the payload onto the resource and validates it.
     * Returns false and fills `errors` with a 400 status if it is invalid.
     */
    private function populateResource(object $resource, array $options, Request $request, Data $data, Context $context): bool
    {
        $this->denormalize($request->getPayload()->all(), $this->resourceManager->getMetadata($options['resource'])->getModelClass(), null, [
            AbstractNormalizer::OBJECT_TO_POPULATE => $resource,
            AbstractNormalizer::GROUPS => $options['populate_groups'],
        ]);

        $violations = $this->resourceManager->validate($resource);
        if (count($violations) > 0) {
            $context->setStatusCode(400);
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = [
                    'property' => $violation->getPropertyPath(),
                    'message' => $violation->getMessage(),
                ];
            }
            $data['errors'] = $errors;

            return false;
        }

        return true;
    }

    private function normalizeResource(object $resource, array $options): mixed
    {
        return $this->normalize($resource, null, ['groups' => $options['groups']]);
    }

    private function configureResourceOptions(OptionsResolver $resolver, bool $populate = false): void
    {
        $resolver->setDefaults([
            'groups' => ['endpoint'],
            'permission' => null,
        ]);

        if ($populate) {
            $resolver->setDefault('populate_groups', ['endpoint.populate']);
        }

        $resolver->setRequired('resource');
    }

    /**
     * Adds a component schema with the fields of the resource that are in one of
     * the given serializer groups, and returns its reference.
     */
    private function describeResourceSchema(Path $path, array $options, array $groups): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $options['resource'].'.'.implode('.', $groups));
        $class = $this->resourceManager->getMetadata($options['resource'])->getModelClass();

        $schema = $path->getDocumentation()->components()->schema($name)->object();
        foreach ($this->classMetadataFactory->getMetadataFor($class)->getAttributesMetadata() as $attribute) {
            if (array_intersect($attribute->getGroups(), $groups)) {
                $schema->property($attribute->getSerializedName() ?? $attribute->getName(), 'schema')
                    ->add($this->describePropertyType($class, $attribute->getName()))
                    ->end();
            }
        }

        return $path->getDocumentation()->components()->ref($name);
    }

    /**
     * OpenAPI type of a property, read from its PHP type. Never returns an
     * empty array, which would be encoded as a JSON list instead of a schema.
     */
    private function describePropertyType(string $class, string $property): array
    {
        $type = property_exists($class, $property) ? (new \ReflectionProperty($class, $property))->getType() : null;
        if (!$type instanceof \ReflectionNamedType) {
            return ['title' => $property];
        }

        $schema = match (true) {
            'int' === $type->getName() => ['type' => 'integer'],
            'float' === $type->getName() => ['type' => 'number'],
            'bool' === $type->getName() => ['type' => 'boolean'],
            'string' === $type->getName() => ['type' => 'string'],
            'array' === $type->getName(), is_a($type->getName(), \Traversable::class, true) => ['type' => 'array'],
            is_a($type->getName(), \DateTimeInterface::class, true) => ['type' => 'string', 'format' => 'date-time'],
            default => ['type' => 'object'],
        };

        if ($type->allowsNull()) {
            $schema['nullable'] = true;
        }

        return $schema;
    }

    private function describeMethod(Path $path, array $options, string $verb, string $summary): Method
    {
        return $path->method($verb)
            ->tags([$options['resource']])
            ->summary($summary);
    }

    private function describeIdParameter(Method $method): void
    {
        $method->parameter('id')
            ->in('path')
            ->description('Id of resource')
            ->required(true)
            ->schema()
                ->string()->end()
            ->end()
        ;

        $method->response('404')->description('Resource not found');
    }

    private function describeRequestBody(Method $method, string $ref): void
    {
        $method->requestBody()
            ->required()
            ->content()
                ->schema()->ref($ref)
        ;

        $method->response('400')
            ->description('Validation failed')
            ->content()
                ->schema()
                    ->object()
                        ->property('errors', 'array')
                            ->items()
                                ->object()
                                    ->property('property', 'string')->end()
                                    ->property('message', 'string')->end()
        ;
    }

    private function describeResourceResponse(Method $method, string $description, string $ref): void
    {
        $method->response('200')
            ->description($description)
            ->content()
                ->schema()
                    ->object()
                        ->property('resource', 'schema')->ref($ref)
        ;
    }

    private function describePermission(Method $method, array $options): void
    {
        if (null !== $options['permission']) {
            $method->response('403')->description('Access denied');
        }
    }
}
