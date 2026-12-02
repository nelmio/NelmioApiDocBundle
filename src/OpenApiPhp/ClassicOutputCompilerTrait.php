<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\OpenApiPhp;

use OpenApi\Specification;

/**
 * Keeps the output of the compilers what it was with the classic pipeline of swagger-php.
 *
 * - a request body is kept whatever the HTTP method of the operation (the classic pipeline did not drop it);
 * - an empty `paths` is kept (it is required by OpenAPI 3.0).
 *
 * @internal
 */
trait ClassicOutputCompilerTrait
{
    protected function acceptsRequestBody(string $method): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function compile(Specification $specification): array
    {
        $document = parent::compile($specification);

        if (isset($document['paths'])) {
            return $document;
        }

        $result = [];
        foreach ($document as $key => $value) {
            if (\in_array($key, ['components', 'security', 'tags', 'externalDocs', 'webhooks'], true) && !isset($result['paths'])) {
                $result['paths'] = new \stdClass();
            }
            $result[$key] = $value;
        }
        $result['paths'] ??= new \stdClass();

        return $result;
    }
}
