# PartnerWebhookApi

All URIs are relative to *http://localhost*

|Method | HTTP request | Description|
|------------- | ------------- | -------------|
|[**partnerWebhookHandlePriceUpdate**](#partnerwebhookhandlepriceupdate) | **POST** /webhooks/stores/{store}/prices | |

# **partnerWebhookHandlePriceUpdate**
> PartnerWebhookHandlePriceUpdate200Response partnerWebhookHandlePriceUpdate(partner_webhook_request)


### Example

```typescript
import {
    PartnerWebhookApi,
    Configuration,
    PartnerWebhookRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new PartnerWebhookApi(configuration);

let store: string; //The store slug (default to undefined)
let partner_webhook_request: PartnerWebhookRequest; //

const { status, data } = await apiInstance.partnerWebhookHandlePriceUpdate(
    store,
    partner_webhook_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **partner_webhook_request** | **PartnerWebhookRequest**|  | |
| **store** | [**string**] | The store slug | defaults to undefined|


### Return type

**PartnerWebhookHandlePriceUpdate200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** |  |  -  |
|**404** | Not found |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

