<?php

namespace App\Contracts;

use App\Models\Product;

interface ProductCopywriter
{
    /**
     * Generate structured marketing copy for a product, grounded in its own
     * scraped data (name, brand, specifications, existing description) so the
     * model elaborates rather than invents specs it wasn't given.
     *
     * @return array{title: string, intro: string, highlights: array<int, string>, sections: array<int, array{heading: string, body: string}>, closing: string}
     */
    public function generate(Product $product): array;
}
