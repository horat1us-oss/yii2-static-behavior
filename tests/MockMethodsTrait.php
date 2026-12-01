<?php

declare(strict_types=1);

namespace Horat1us\Yii\Tests;

/**
 * Replacement for MockBuilder::setMethodsExcept() removed in PHPUnit 10.
 * Returns all doubleable public methods of the class except given ones.
 */
trait MockMethodsTrait
{
    /**
     * @param class-string $className
     * @param string[] $except
     * @return string[]
     */
    protected static function methodsExcept(string $className, array $except): array
    {
        $reflection = new \ReflectionClass($className);
        $methods = [];
        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isConstructor()
                || $method->isDestructor()
                || $method->isFinal()
                || $method->isStatic()
                || str_starts_with($method->getName(), '__')
                || in_array($method->getName(), $except, true)
            ) {
                continue;
            }
            $methods[] = $method->getName();
        }
        return $methods;
    }
}
