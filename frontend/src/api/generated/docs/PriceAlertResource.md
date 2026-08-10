# PriceAlertResource


## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **number** |  | [default to undefined]
**product** | [**ProductDetailResource**](ProductDetailResource.md) |  | [optional] [default to undefined]
**target_price** | **string** |  | [default to undefined]
**condition** | **string** |  | [default to undefined]
**alert_type** | [**PriceAlertType**](PriceAlertType.md) |  | [default to undefined]
**min_price_reduction** | **string** |  | [default to undefined]
**starting_price** | **string** |  | [default to undefined]
**is_active** | **boolean** |  | [default to undefined]
**is_triggered** | **boolean** |  | [default to undefined]
**triggered_at** | **string** |  | [default to undefined]
**created_at** | **string** |  | [default to undefined]
**updated_at** | **string** |  | [default to undefined]

## Example

```typescript
import { PriceAlertResource } from './api';

const instance: PriceAlertResource = {
    id,
    product,
    target_price,
    condition,
    alert_type,
    min_price_reduction,
    starting_price,
    is_active,
    is_triggered,
    triggered_at,
    created_at,
    updated_at,
};
```

[[Back to Model list]](../README.md#documentation-for-models) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to README]](../README.md)
