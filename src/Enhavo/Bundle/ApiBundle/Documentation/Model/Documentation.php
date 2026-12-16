<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ApiBundle\Documentation\Model;

use Symfony\Component\Routing\Route;

class Documentation
{
    private array $data = [];

    /**
     * @param string $schemaRefPrefix where references to component schemas point to, e.g. "#/$defs/" for a standalone JSON schema
     */
    public function __construct(
        private readonly string $schemaRefPrefix = '#/components/schemas/',
    ) {
    }

    public function getSchemaRefPrefix(): string
    {
        return $this->schemaRefPrefix;
    }

    public function path($url): Path
    {
        if (!isset($this->data['paths'])) {
            $this->data['paths'] = [];
        }

        if (is_string($url)) {
            if (!isset($this->data['paths'][$url])) {
                $this->data['paths'][$url] = [];
            }
            $path = &$this->data['paths'][$url];
        } elseif ($url instanceof Route) {
            if (!isset($this->data['paths'][$url->getPath()])) {
                $this->data['paths'][$url->getPath()] = [];
            }
            $path = &$this->data['paths'][$url->getPath()];
        } else {
            throw new \Exception();
        }

        return new Path($path, $this);
    }

    public function version($version): self
    {
        $this->data['openapi'] = $version;

        return $this;
    }

    public function info(): Info
    {
        if (!array_key_exists('info', $this->data)) {
            $this->data['info'] = [];
        }

        return new Info($this->data['info'], $this);
    }

    public function server($url): Server
    {
        if (!isset($this->data['servers'])) {
            $this->data['servers'] = [];
        }

        foreach ($this->data['servers'] as $key => $server) {
            if ($server['url'] === $url) {
                return new Server($this->data['servers'][$key], $this);
            }
        }

        $server = ['url' => $url];
        $this->data['servers'][] = &$server;

        return new Server($server, $this);
    }

    public function tag($name): Tag
    {
        if (!isset($this->data['tags'])) {
            $this->data['tags'] = [];
        }

        foreach ($this->data['tags'] as $key => $tag) {
            if ($tag['name'] === $name) {
                return new Tag($this->data['tags'][$key], $this);
            }
        }

        $tag = ['name' => $name];
        $this->data['tags'][] = &$tag;

        return new Tag($tag, $this);
    }

    public function components(): Components
    {
        if (!array_key_exists('components', $this->data)) {
            $this->data['components'] = [];
        }

        return new Components($this->data['components'], $this);
    }

    public function security(array $requirement): self
    {
        if (!array_key_exists('security', $this->data)) {
            $this->data['security'] = [];
        }

        $this->data['security'][] = $requirement;

        return $this;
    }

    public function externalDocs(): ExternalDocs
    {
        if (!array_key_exists('externalDocs', $this->data)) {
            $this->data['externalDocs'] = [];
        }

        return new ExternalDocs($this->data['externalDocs'], $this);
    }

    public function getOutput(): array
    {
        $output = $this->data;
        if (isset($output['components']['schemas'])) {
            $output['components']['schemas'] = array_map(fn ($schema) => self::normalizeSchema($schema), $output['components']['schemas']);
        }
        if (isset($output['paths'])) {
            $output['paths'] = self::normalizeSchemas($output['paths']);
        }

        return $output;
    }

    /**
     * An empty schema or an empty properties map must be encoded as JSON object "{}", not as list "[]"
     */
    public static function normalizeSchema(array|\stdClass $schema): array|\stdClass
    {
        if ($schema instanceof \stdClass || [] === $schema) {
            return new \stdClass();
        }

        foreach (['properties', 'patternProperties', '$defs'] as $mapKey) {
            if (isset($schema[$mapKey]) && is_array($schema[$mapKey])) {
                $schema[$mapKey] = [] === $schema[$mapKey]
                    ? new \stdClass()
                    : array_map(fn ($child) => is_array($child) ? self::normalizeSchema($child) : $child, $schema[$mapKey]);
            }
        }

        foreach (['items', 'additionalProperties', 'not', 'contains'] as $schemaKey) {
            if (isset($schema[$schemaKey]) && is_array($schema[$schemaKey])) {
                $schema[$schemaKey] = self::normalizeSchema($schema[$schemaKey]);
            }
        }

        foreach (['oneOf', 'anyOf', 'allOf', 'prefixItems'] as $listKey) {
            if (isset($schema[$listKey]) && is_array($schema[$listKey])) {
                $schema[$listKey] = array_map(fn ($child) => is_array($child) ? self::normalizeSchema($child) : $child, $schema[$listKey]);
            }
        }

        return $schema;
    }

    /**
     * Normalizes every "schema" inside paths (parameters, request bodies and responses)
     */
    private static function normalizeSchemas(array $node): array
    {
        foreach ($node as $key => $value) {
            if (!is_array($value)) {
                continue;
            }
            $node[$key] = 'schema' === $key ? self::normalizeSchema($value) : self::normalizeSchemas($value);
        }

        return $node;
    }

    public function getDocumentation(): Documentation
    {
        return $this;
    }
}
