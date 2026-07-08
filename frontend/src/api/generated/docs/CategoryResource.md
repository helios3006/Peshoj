# CategoryResource


## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **number** |  | [default to undefined]
**name** | **string** |  | [default to undefined]
**slug** | **string** |  | [default to undefined]
**description** | **string** |  | [default to undefined]
**icon** | **string** |  | [default to undefined]
**image** | **string** |  | [default to undefined]
**parent_id** | **number** |  | [default to undefined]
**parent** | [**CategoryResource**](CategoryResource.md) |  | [optional] [default to undefined]
**children** | [**Array&lt;CategoryResource&gt;**](CategoryResource.md) |  | [optional] [default to undefined]
**created_at** | **string** |  | [default to undefined]
**updated_at** | **string** |  | [default to undefined]

## Example

```typescript
import { CategoryResource } from './api';

const instance: CategoryResource = {
    id,
    name,
    slug,
    description,
    icon,
    image,
    parent_id,
    parent,
    children,
    created_at,
    updated_at,
};
```

[[Back to Model list]](../README.md#documentation-for-models) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to README]](../README.md)
