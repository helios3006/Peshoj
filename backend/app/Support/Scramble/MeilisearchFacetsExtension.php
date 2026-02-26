<?php

namespace App\Support\Scramble;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\NumberType;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\Str;

class MeilisearchFacetsExtension extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo)
    {
        $method = $routeInfo->methodName();
        // Only target the search method in your ProductController
        if (!Str::contains($routeInfo->className(), 'ProductController') || $method !== 'search') {
            return;
        }

        // 1. Get the facets from your config
        $facetAttributes = config('scout.meilisearch.index-settings.products.filterableAttributes', []);

        // 2. Add the main search and category parameters
        $operation->addParameters([
            Parameter::make('q', 'query')
                ->description('Search query')
                ->setSchema(Schema::fromType(new StringType())),
        ]);

         // 3. Add a query parameter for each facet
        foreach ($facetAttributes as $facet) {
            // 1. Define the Schema (Array of Strings)
            $arrayType = new ArrayType();
            $arrayType->setItems(new StringType());

            // 2. Instantiate using the constructor or ::make()
            $parameter = Parameter::make($facet, 'query')
                ->description("Filter results by $facet")
                ->setSchema(Schema::fromType($arrayType));

            // Optional: for array params in URLs, 'explode' is usually true by default in OpenAPI 3
            // which results in brand[]=A&brand[]=B
            $parameter->setExplode(true);

            $operation->addParameters([$parameter]);
        }

        // 4. Add Price Range Parameters
        $operation->addParameters([
            Parameter::make('price_min', 'query')
                ->description('Minimum price filter')
                ->setSchema(Schema::fromType(new NumberType())),
            Parameter::make('price_max', 'query')
                ->description('Maximum price filter')
                ->setSchema(Schema::fromType(new NumberType())),
        ]);
    }
}
