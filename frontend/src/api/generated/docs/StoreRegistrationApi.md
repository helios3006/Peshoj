# StoreRegistrationApi

All URIs are relative to *http://localhost*

|Method | HTTP request | Description|
|------------- | ------------- | -------------|
|[**storeRegistrationStore**](#storeregistrationstore) | **POST** /store-registrations | Submit a store\&#39;s application to join Peshoj as a listed seller. Public endpoint — reviewed by staff in the Filament admin|

# **storeRegistrationStore**
> StoreRegistrationStore201Response storeRegistrationStore(store_registration_request)


### Example

```typescript
import {
    StoreRegistrationApi,
    Configuration,
    StoreRegistrationRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new StoreRegistrationApi(configuration);

let store_registration_request: StoreRegistrationRequest; //

const { status, data } = await apiInstance.storeRegistrationStore(
    store_registration_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **store_registration_request** | **StoreRegistrationRequest**|  | |


### Return type

**StoreRegistrationStore201Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**201** |  |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

