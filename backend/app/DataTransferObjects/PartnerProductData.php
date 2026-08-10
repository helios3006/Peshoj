<?php

namespace App\DataTransferObjects;

/**
 * Normalized shape both the partner webhook payload and any per-store
 * PartnerApiClient implementation are mapped into before reaching
 * PartnerProductSyncService — keeps the sync logic store-agnostic.
 */
readonly class PartnerProductData
{
    public function __construct(
        public string $sku,
        public string $title,
        public float $price,
        public ?float $originalPrice,
        public string $currencyCode,
        public string $productUrl,
        public string $categorySlug,
        public ?string $brand,
        public ?string $description,
        public bool $inStock,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sku: (string) $data['sku'],
            title: (string) $data['title'],
            price: (float) $data['price'],
            originalPrice: isset($data['original_price']) ? (float) $data['original_price'] : null,
            currencyCode: isset($data['currency']) ? (string) $data['currency'] : 'ALL',
            productUrl: (string) $data['product_url'],
            categorySlug: (string) $data['category_slug'],
            brand: isset($data['brand']) ? (string) $data['brand'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            inStock: ($data['stock_status'] ?? 'in_stock') !== 'out_of_stock',
        );
    }
}
