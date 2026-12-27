<?php

namespace Hgabka\SimpleContentBundle\Api;

use Hgabka\NodeBundle\Api\OpenApi\OpenApiProviderInterface;

/**
 * The endpoints of the simple content bundle in the OpenAPI description of the node bundle.
 */
final readonly class SimpleContentApiDescription implements OpenApiProviderInterface
{
    private const array STRING = ['type' => 'string'];

    public function getOperations(): array
    {
        return [
            'hgabka_simplecontent_api_contents' => $this->operation('Every simple content', 'SimpleContentList', [['name' => 'locale', 'schema' => self::STRING]]),
            'hgabka_simplecontent_api_content' => $this->operation('A simple content by its name', 'SimpleContent', [['name' => 'locale', 'schema' => self::STRING], ['name' => 'name', 'schema' => self::STRING]]),
        ];
    }

    public function getSchemas(): array
    {
        return [
            'SimpleContentList' => $this->object(['locale' => self::STRING, 'contents' => ['type' => 'object', 'description' => 'name => value']]),
            'SimpleContent' => $this->object(['locale' => self::STRING, 'name' => self::STRING, 'value' => self::STRING]),
        ];
    }

    /**
     * @param list<array<string, mixed>> $parameters
     *
     * @return array<string, mixed>
     */
    private function operation(string $summary, string $schema, array $parameters = []): array
    {
        return [
            'summary' => $summary,
            'tags' => ['contents'],
            'parameters' => $parameters,
            'responses' => ['200' => ['description' => 'OK', 'content' => ['application/json' => ['schema' => $this->ref($schema)]]]],
        ];
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<string>         $optional
     *
     * @return array<string, mixed>
     */
    private function object(array $properties, array $optional = []): array
    {
        return ['type' => 'object', 'required' => array_values(array_diff(array_keys($properties), $optional)), 'properties' => $properties];
    }

    /**
     * @return array{'$ref': string}
     */
    private function ref(string $schema): array
    {
        return ['$ref' => '#/components/schemas/' . $schema];
    }
}
