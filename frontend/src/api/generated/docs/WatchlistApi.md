# WatchlistApi

All URIs are relative to *http://localhost*

|Method | HTTP request | Description|
|------------- | ------------- | -------------|
|[**watchlistDestroy**](#watchlistdestroy) | **DELETE** /watchlist/{id} | Remove from watchlist|
|[**watchlistIndex**](#watchlistindex) | **GET** /watchlist | Get user\&#39;s watchlist|
|[**watchlistStore**](#watchliststore) | **POST** /watchlist | Add product to watchlist|

# **watchlistDestroy**
> WatchlistDestroy200Response watchlistDestroy()


### Example

```typescript
import {
    WatchlistApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new WatchlistApi(configuration);

let id: number; // (default to undefined)

const { status, data } = await apiInstance.watchlistDestroy(
    id
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **id** | [**number**] |  | defaults to undefined|


### Return type

**WatchlistDestroy200Response**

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

# **watchlistIndex**
> WatchlistIndex200Response watchlistIndex()


### Example

```typescript
import {
    WatchlistApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new WatchlistApi(configuration);

const { status, data } = await apiInstance.watchlistIndex();
```

### Parameters
This endpoint does not have any parameters.


### Return type

**WatchlistIndex200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | Array of &#x60;WatchlistResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **watchlistStore**
> WatchlistStore201Response watchlistStore(watchlist_store_request)


### Example

```typescript
import {
    WatchlistApi,
    Configuration,
    WatchlistStoreRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new WatchlistApi(configuration);

let watchlist_store_request: WatchlistStoreRequest; //

const { status, data } = await apiInstance.watchlistStore(
    watchlist_store_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **watchlist_store_request** | **WatchlistStoreRequest**|  | |


### Return type

**WatchlistStore201Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**201** | &#x60;WatchlistResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

