# PartnerWebhookRequest

Validates PriceComparison\'s own webhook contract for partner price/stock push updates — partners are asked to conform to this shape rather than each shipping their native format, so PartnerWebhookController and PartnerProductSyncService stay store-agnostic. Signature verification happens earlier, in VerifyPartnerWebhookSignature.

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**items** | [**Array&lt;PartnerWebhookRequestItemsInner&gt;**](PartnerWebhookRequestItemsInner.md) |  | [default to undefined]

## Example

```typescript
import { PartnerWebhookRequest } from './api';

const instance: PartnerWebhookRequest = {
    items,
};
```

[[Back to Model list]](../README.md#documentation-for-models) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to README]](../README.md)
