# ProductSearch200Response


## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**products** | [**Array&lt;ProductResource&gt;**](ProductResource.md) |  | [default to undefined]
**filters** | **{ [key: string]: { [key: string]: number; }; }** |  | [default to undefined]
**price_ranges** | [**ProductSearch200ResponsePriceRanges**](ProductSearch200ResponsePriceRanges.md) |  | [default to undefined]
**total** | **number** |  | [default to undefined]
**current_page** | **number** |  | [default to undefined]
**per_page** | **number** |  | [default to undefined]
**last_page** | **number** |  | [default to undefined]
**has_more** | **boolean** |  | [default to undefined]

## Example

```typescript
import { ProductSearch200Response } from './api';

const instance: ProductSearch200Response = {
    products,
    filters,
    price_ranges,
    total,
    current_page,
    per_page,
    last_page,
    has_more,
};
```

[[Back to Model list]](../README.md#documentation-for-models) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to README]](../README.md)
