# BannerApi

All URIs are relative to *http://localhost*

|Method | HTTP request | Description|
|------------- | ------------- | -------------|
|[**bannerShow**](#bannershow) | **GET** /banners/{page} | Get the active banner for a page (e.g. \&quot;deals\&quot;, \&quot;trending\&quot;)|

# **bannerShow**
> BannerShow200Response bannerShow()


### Example

```typescript
import {
    BannerApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new BannerApi(configuration);

let page: string; // (default to undefined)

const { status, data } = await apiInstance.bannerShow(
    page
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **page** | [**string**] |  | defaults to undefined|


### Return type

**BannerShow200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | &#x60;BannerResource&#x60; |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

