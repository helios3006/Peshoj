# ProductPriceResource


## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **number** |  | [default to undefined]
**store** | [**StoreResource**](StoreResource.md) |  | [optional] [default to undefined]
**currency** | [**CurrencyResource**](CurrencyResource.md) |  | [optional] [default to undefined]
**price** | **string** |  | [default to undefined]
**original_price** | **string** |  | [default to undefined]
**is_on_sale** | **number** |  | [default to undefined]
**discount_percentage** | **string** |  | [default to undefined]
**stock_status** | [**StockStatus**](StockStatus.md) |  | [default to undefined]
**condition** | [**ProductCondition**](ProductCondition.md) |  | [default to undefined]
**product_url** | **string** |  | [default to undefined]
**is_available** | **boolean** |  | [default to undefined]
**last_checked_at** | **string** |  | [default to undefined]
**is_stale** | **string** |  | [default to undefined]

## Example

```typescript
import { ProductPriceResource } from './api';

const instance: ProductPriceResource = {
    id,
    store,
    currency,
    price,
    original_price,
    is_on_sale,
    discount_percentage,
    stock_status,
    condition,
    product_url,
    is_available,
    last_checked_at,
    is_stale,
};
```

[[Back to Model list]](../README.md#documentation-for-models) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to README]](../README.md)
