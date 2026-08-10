# PriceAlertApi

All URIs are relative to *http://localhost*

|Method | HTTP request | Description|
|------------- | ------------- | -------------|
|[**priceAlertDestroy**](#pricealertdestroy) | **DELETE** /price-alerts/{id} | Delete price alert|
|[**priceAlertIndex**](#pricealertindex) | **GET** /price-alerts | Get user\&#39;s price alerts|
|[**priceAlertStore**](#pricealertstore) | **POST** /price-alerts | Create price alert|
|[**priceAlertUpdate**](#pricealertupdate) | **PUT** /price-alerts/{id} | Update an existing price alert (target price / drop threshold, mode, condition). Reactivates the alert if it had already fired|

# **priceAlertDestroy**
> PriceAlertDestroy200Response priceAlertDestroy()


### Example

```typescript
import {
    PriceAlertApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new PriceAlertApi(configuration);

let id: number; // (default to undefined)

const { status, data } = await apiInstance.priceAlertDestroy(
    id
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **id** | [**number**] |  | defaults to undefined|


### Return type

**PriceAlertDestroy200Response**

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

# **priceAlertIndex**
> PriceAlertIndex200Response priceAlertIndex()


### Example

```typescript
import {
    PriceAlertApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new PriceAlertApi(configuration);

const { status, data } = await apiInstance.priceAlertIndex();
```

### Parameters
This endpoint does not have any parameters.


### Return type

**PriceAlertIndex200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | Array of &#x60;PriceAlertResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **priceAlertStore**
> PriceAlertStore201Response priceAlertStore(price_alert_store_request)


### Example

```typescript
import {
    PriceAlertApi,
    Configuration,
    PriceAlertStoreRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new PriceAlertApi(configuration);

let price_alert_store_request: PriceAlertStoreRequest; //

const { status, data } = await apiInstance.priceAlertStore(
    price_alert_store_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **price_alert_store_request** | **PriceAlertStoreRequest**|  | |


### Return type

**PriceAlertStore201Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**201** | &#x60;PriceAlertResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **priceAlertUpdate**
> PriceAlertStore201Response priceAlertUpdate(price_alert_update_request)


### Example

```typescript
import {
    PriceAlertApi,
    Configuration,
    PriceAlertUpdateRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new PriceAlertApi(configuration);

let id: number; // (default to undefined)
let price_alert_update_request: PriceAlertUpdateRequest; //

const { status, data } = await apiInstance.priceAlertUpdate(
    id,
    price_alert_update_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **price_alert_update_request** | **PriceAlertUpdateRequest**|  | |
| **id** | [**number**] |  | defaults to undefined|


### Return type

**PriceAlertStore201Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | &#x60;PriceAlertResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

