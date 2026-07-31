# ProductReviewApi

All URIs are relative to *http://localhost*

|Method | HTTP request | Description|
|------------- | ------------- | -------------|
|[**productReviewDestroy**](#productreviewdestroy) | **DELETE** /reviews/{id} | Delete the current user\&#39;s review|
|[**productReviewIndex**](#productreviewindex) | **GET** /products/{slug}/reviews | Get reviews for a product, with a rating summary and the current user\&#39;s own review (if any)|
|[**productReviewStore**](#productreviewstore) | **POST** /products/{slug}/reviews | Create or update the current user\&#39;s review for a product|

# **productReviewDestroy**
> ProductReviewDestroy200Response productReviewDestroy()


### Example

```typescript
import {
    ProductReviewApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductReviewApi(configuration);

let id: number; // (default to undefined)

const { status, data } = await apiInstance.productReviewDestroy(
    id
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **id** | [**number**] |  | defaults to undefined|


### Return type

**ProductReviewDestroy200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** |  |  -  |
|**401** | Unauthenticated |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **productReviewIndex**
> ProductReviewIndex200Response productReviewIndex()


### Example

```typescript
import {
    ProductReviewApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductReviewApi(configuration);

let slug: string; // (default to undefined)

const { status, data } = await apiInstance.productReviewIndex(
    slug
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **slug** | [**string**] |  | defaults to undefined|


### Return type

**ProductReviewIndex200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** |  |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **productReviewStore**
> ProductReviewStore200Response productReviewStore(product_review_store_request)


### Example

```typescript
import {
    ProductReviewApi,
    Configuration,
    ProductReviewStoreRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductReviewApi(configuration);

let slug: string; // (default to undefined)
let product_review_store_request: ProductReviewStoreRequest; //

const { status, data } = await apiInstance.productReviewStore(
    slug,
    product_review_store_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **product_review_store_request** | **ProductReviewStoreRequest**|  | |
| **slug** | [**string**] |  | defaults to undefined|


### Return type

**ProductReviewStore200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | &#x60;ProductReviewResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

