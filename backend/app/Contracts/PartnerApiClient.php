<?php

namespace App\Contracts;

use App\DataTransferObjects\PartnerProductData;
use App\Models\Store;
use Illuminate\Support\Collection;

/**
 * Implemented once per partner once their actual API is available (bind the
 * concrete class in config/partner_integrations.php). Used by the
 * partners:sync-catalog command for the initial backfill and periodic
 * reconciliation alongside webhook push updates.
 */
interface PartnerApiClient
{
    /**
     * @return Collection<int, PartnerProductData>
     */
    public function fetchProducts(Store $store): Collection;
}
