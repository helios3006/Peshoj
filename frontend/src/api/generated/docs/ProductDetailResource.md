# ProductDetailResource


## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **number** |  | [default to undefined]
**name** | **string** |  | [default to undefined]
**slug** | **string** |  | [default to undefined]
**description** | **string** |  | [default to undefined]
**short_description** | **string** |  | [default to undefined]
**brand** | **string** |  | [default to undefined]
**model** | **string** |  | [default to undefined]
**sku** | **string** |  | [default to undefined]
**specifications** | **Array&lt;any&gt;** |  | [default to undefined]
**ai_description** | **string** |  | [default to undefined]
**category** | [**CategoryResource**](CategoryResource.md) |  | [optional] [default to undefined]
**images** | [**Array&lt;ProductImageResource&gt;**](ProductImageResource.md) |  | [optional] [default to undefined]
**prices** | [**Array&lt;ProductPriceResource&gt;**](ProductPriceResource.md) |  | [optional] [default to undefined]
**variants** | [**Array&lt;ProductVariantResource&gt;**](ProductVariantResource.md) |  | [optional] [default to undefined]
**view_count** | **number** |  | [default to undefined]

## Example

```typescript
import { ProductDetailResource } from './api';

const instance: ProductDetailResource = {
    id,
    name,
    slug,
    description,
    short_description,
    brand,
    model,
    sku,
    specifications,
    ai_description,
    category,
    images,
    prices,
    variants,
    view_count,
};
```

[[Back to Model list]](../README.md#documentation-for-models) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to README]](../README.md)
