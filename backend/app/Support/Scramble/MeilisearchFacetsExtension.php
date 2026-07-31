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
    if (!Str::contains($routeInfo->className(), 'ProductController')) {
        return;
    }

    if ($method === 'topDiscounts' || $method === 'trending') {
        $operation->addParameters([
            Parameter::make('page', 'query')
                ->description('Page number for pagination (default: 1)')
                ->setSchema(Schema::fromType(new NumberType())),
            Parameter::make('per_page', 'query')
                ->description('Number of items per page (12-48, default: 24)')
                ->setSchema(Schema::fromType(new NumberType())),
        ]);

        return;
    }

    if ($method !== 'search') {
        return;
    }

    // 1. Get attributes from config
    $settings = config('scout.meilisearch.index-settings.products', []);
    $facetAttributes = $settings['filterableAttributes'] ?? [];
    $sortableAttributes = $settings['sortableAttributes'] ?? [];

    // 2. Existing Search Parameter
    $operation->addParameters([
        Parameter::make('q', 'query')
            ->description('Search query')
            ->setSchema(Schema::fromType(new StringType())),
    ]);

    // 3. Add Filterable Facets (Your existing loop)
    foreach ($facetAttributes as $facet) {
        $arrayType = new ArrayType();
        $arrayType->setItems(new StringType());

        $operation->addParameters([
            Parameter::make($facet, 'query')
                ->description("Filter results by $facet")
                ->setSchema(Schema::fromType($arrayType))
                ->setExplode(true)
        ]);
    }

    // 4. NEW: Add Sortable Attributes
    if (!empty($sortableAttributes)) {
        $sortDescription = "Sort results. Available fields: " . implode(', ', $sortableAttributes) . ". Example: price:asc";

        $sortType = new ArrayType();
        $sortType->setItems(new StringType());

        $operation->addParameters([
            Parameter::make('sort', 'query')
                ->description($sortDescription)
                ->setSchema(Schema::fromType($sortType))
                ->setExplode(true)
        ]);
    }

    // 5. Existing Price Range Parameters
    $operation->addParameters([
        Parameter::make('price_min', 'query')
            ->description('Minimum price filter')
            ->setSchema(Schema::fromType(new NumberType())),
        Parameter::make('price_max', 'query')
            ->description('Maximum price filter')
            ->setSchema(Schema::fromType(new NumberType())),
    ]);

    // 6. Pagination Parameters
    $operation->addParameters([
        Parameter::make('page', 'query')
            ->description('Page number for pagination (default: 1)')
            ->setSchema(Schema::fromType(new NumberType())),
        Parameter::make('per_page', 'query')
            ->description('Number of items per page (12-48, default: 24)')
            ->setSchema(Schema::fromType(new NumberType())),
    ]);
}
}
