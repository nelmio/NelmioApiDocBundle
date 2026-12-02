<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\RouteDescriber;

use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Spec as OA;
use OpenApi\Specification;
use Symfony\Component\Routing\Route;

/**
 * Should be last route describer executed to make sure all params are set.
 */
final class RouteMetadataDescriber implements RouteDescriberInterface
{
    use RouteDescriberTrait;

    private const ALPHANUM_EXPANDED_REGEX = '/^[-a-zA-Z0-9_]*$/';

    public function describe(Specification $specification, Route $route, \ReflectionMethod $reflectionMethod): void
    {
        foreach ($this->getOperations($specification, $route) as $operation) {
            $requirements = $route->getRequirements();
            $compiledRoute = $route->compile();
            $existingParams = $this->getRefParams($specification, $operation);

            // Don't include host requirements
            foreach ($compiledRoute->getPathVariables() as $pathVariable) {
                if ('_format' === $pathVariable) {
                    continue;
                }

                $paramId = $pathVariable.'/path';
                $parameter = $existingParams[$paramId] ?? null;
                if (null !== $parameter) {
                    if (true !== $parameter->required) {
                        throw new \LogicException(\sprintf('Global parameter "%s" is used as part of route "%s" and must be set as "required"', $pathVariable, $route->getPath()));
                    }

                    continue;
                }

                $parameter = Util::getOperationParameter($operation, $pathVariable, 'path');
                $parameter->required = true;

                $parameter->schema ??= new OA\Schema();

                if (null === $parameter->schema->type) {
                    $parameter->schema->type = 'string';
                }

                // handle pattern and possible enum values
                if (isset($requirements[$pathVariable])) {
                    $req = $requirements[$pathVariable];
                    $enumValues = $this->getPossibleEnumValues($req);
                    if ([] !== $enumValues && null === $parameter->schema->pattern) {
                        $parameter->schema->enum = $enumValues;
                    }
                    // add the pattern anyway
                    if (null === $parameter->schema->pattern) {
                        $parameter->schema->pattern = $requirements[$pathVariable];
                    }
                }
            }
        }
    }

    /**
     * The '$ref' parameters need special handling, since their objects are missing 'name' and 'in'.
     *
     * @return OA\Parameter[] existing $ref parameters
     */
    private function getRefParams(Specification $specification, OA\Operation $operation): array
    {
        $globalParams = [];
        foreach ($specification->parameters as $globalParameter) {
            // index the parameters with the reference names actually used
            if (null !== $globalParameter->component) {
                $globalParams[$globalParameter->component] = $globalParameter;
            }
        }
        $existingParams = [];

        foreach ($operation->parameters ?? [] as $parameter) {
            $ref = $parameter->getRefValue();
            if (null === $ref) {
                // we only concern ourselves with '$ref' parameters, so continue the loop
                continue;
            }

            $ref = mb_substr($ref, 24); // trim the '#/components/parameters/' part of ref
            if (!isset($globalParams[$ref])) {
                // this shouldn't happen during proper configs, but in case of bad config, just ignore it here
                continue;
            }

            $refParameter = $globalParams[$ref];

            // param ids are in form {name}/{in}
            $existingParams[\sprintf('%s/%s', $refParameter->name, $refParameter->in)] = $refParameter;
        }

        return $existingParams;
    }

    /**
     * returns array of separated alphanumeric (including '-', '_') strings from a simple OR regex requirement pattern.
     * (routing parameters containing enums have already been resolved to that format at this time).
     *
     * @param string $reqPattern a requirement pattern to match, e.g. 'a.html|b.html'
     *
     * @return array<string>
     */
    private function getPossibleEnumValues(string $reqPattern): array
    {
        $requirements = [];
        if (str_contains($reqPattern, '|')) {
            $parts = explode('|', $reqPattern);
            foreach ($parts as $part) {
                if ('' === $part || 0 === preg_match(self::ALPHANUM_EXPANDED_REGEX, $part)) {
                    // we check a complex regex expression containing | - abort in that case
                    return [];
                }
                $requirements[] = $part;
            }
        }

        return $requirements;
    }
}
