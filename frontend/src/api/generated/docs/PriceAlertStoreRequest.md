# PriceAlertStoreRequest


## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**product_id** | **number** |  | [default to undefined]
**alert_type** | **string** |  | [default to undefined]
**condition** | **string** |  | [optional] [default to undefined]
**target_price** | **number** |  | [optional] [default to undefined]
**min_price_reduction** | **number** |  | [optional] [default to undefined]

## Example

```typescript
import { PriceAlertStoreRequest } from './api';

const instance: PriceAlertStoreRequest = {
    product_id,
    alert_type,
    condition,
    target_price,
    min_price_reduction,
};
```

[[Back to Model list]](../README.md#documentation-for-models) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to README]](../README.md)
