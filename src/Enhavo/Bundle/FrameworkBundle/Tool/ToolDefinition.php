<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tool;

/**
 * Describes a tool for its caller: name, description and the parameters as JSON schema
 */
class ToolDefinition
{
    public ?string $description = null;

    /** @var array<string, array> JSON schema of each parameter, keyed by parameter name */
    public array $properties = [];

    /** @var string[] Names of the required parameters */
    public array $required = [];

    /** @var array<string, array> Shared JSON schemas, referenced from the parameters with "#/$defs/<name>" */
    public array $definitions = [];

    /**
     * Set by types with big schemas: the agent first gets only the lazy description and parameters and fetches
     * the full schema with a separate call when it needs the tool.
     */
    public bool $lazySchema = false;

    public function __construct(
        public readonly string $name,
    ) {
    }

    /**
     * @param array $schema JSON schema of the parameter, e.g. ['type' => 'integer', 'description' => '...']
     */
    public function addParameter(string $name, array $schema, bool $required = true): void
    {
        $this->properties[$name] = $schema;

        $this->required = array_values(array_diff($this->required, [$name]));
        if ($required) {
            $this->required[] = $name;
        }
    }

    public function removeParameter(string $name): void
    {
        unset($this->properties[$name]);
        $this->required = array_values(array_diff($this->required, [$name]));
    }

    /**
     * Builds the parameters as JSON schema object
     */
    public function getParameters(): array
    {
        $parameters = [
            'type' => 'object',
            'properties' => (object) $this->properties,
        ];

        if (count($this->required) > 0) {
            $parameters['required'] = $this->required;
        }

        if (count($this->definitions) > 0) {
            $parameters['$defs'] = $this->definitions;
        }

        return $parameters;
    }
}
