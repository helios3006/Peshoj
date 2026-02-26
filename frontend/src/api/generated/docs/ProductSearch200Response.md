# ProductSearch200Response


## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**products** | [**Array&lt;ProductResource&gt;**](ProductResource.md) |  | [default to undefined]
**filters** | **{ [key: string]: { [key: string]: number; }; }** |  | [default to undefined]
**price_ranges** | [**ProductSearch200ResponsePriceRanges**](ProductSearch200ResponsePriceRanges.md) |  | [default to undefined]
**total** | **number** |  | [default to undefined]

## Example

```typescript
import { ProductSearch200Response } from './api';

const instance: ProductSearch200Response = {
    products,
    filters,
    price_ranges,
    total,
};
```

[[Back to Model list]](../README.md#documentation-for-models) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to README]](../README.md)
