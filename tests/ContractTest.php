<?php

declare(strict_types=1);

namespace CobreBase\Tests;

use CobreBase\CobreBase;
use CobreBase\Generated\OperationCatalog;
use PHPUnit\Framework\TestCase;

/** Chama todos os métodos do SDK e compara as rotas com o catálogo gerado da referência pública. */
final class ContractTest extends TestCase
{
    public function testEveryOperationHasAMethod(): void
    {
        $called = [];
        $cb = new CobreBase([
            'api_key' => 'cb_test_secret',
            'base_url' => 'http://api.test',
            'handler' => function (string $method, string $url) use (&$called): array {
                $called[] = $method.' '.preg_replace('/ID\d/', '{}', (string) parse_url($url, PHP_URL_PATH));

                return ['status' => 200, 'body' => '{"id":"x_1","status":"ready"}'];
            },
        ]);

        foreach (get_object_vars($cb) as $resource) {
            foreach ((new \ReflectionObject($resource))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->isConstructor()) {
                    continue;
                }
                $arguments = [];
                foreach ($method->getParameters() as $index => $parameter) {
                    if ($parameter->isOptional()) {
                        break;
                    }
                    $arguments[] = match ((string) $parameter->getType()) {
                        'string' => 'ID'.$index,
                        'int' => 1,
                        default => [],
                    };
                }
                $result = $method->invokeArgs($resource, $arguments);
                if ($result instanceof \Generator) {
                    iterator_to_array($result, false);
                }
            }
        }

        $expected = array_map(
            static fn (array $operation): string => $operation['method'].' '.preg_replace('/\{\w+\}/', '{}', $operation['path']),
            OperationCatalog::operations(),
        );
        $called = array_filter(array_unique($called), static fn (string $route): bool => ! str_contains($route, '/v1/test_'));
        $this->assertSame([], array_values(array_diff($expected, $called)), 'Operação sem método');
        $this->assertSame([], array_values(array_diff($called, $expected)), 'Método sem operação');
    }
}
