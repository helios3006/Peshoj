# ProductApi

All URIs are relative to *http://localhost*

|Method | HTTP request | Description|
|------------- | ------------- | -------------|
|[**productIndex**](#productindex) | **GET** /products | Get all products with filters|
|[**productPopularByCategory**](#productpopularbycategory) | **GET** /categories/{slug}/products/popular | Get popular products by category slug. Includes all descendant categories. Falls back to ancestors if the subtree has no products|
|[**productPriceDrops**](#productpricedrops) | **GET** /products/price-drops | Get products with recent price drops|
|[**productPriceHistory**](#productpricehistory) | **GET** /products/{slug}/price-history | Get the product\&#39;s price history, as the lowest price recorded across all stores per day, for use in a price-over-time chart|
|[**productSearch**](#productsearch) | **GET** /products/search | Search and filter products with Meilisearch|
|[**productShow**](#productshow) | **GET** /products/{slug} | Get single product with all details|
|[**productTopDiscounts**](#producttopdiscounts) | **GET** /products/top-discounts | Get products with the highest discount percentage|
|[**productTrending**](#producttrending) | **GET** /products/trending | Get trending products (most viewed)|

# **productIndex**
> ProductIndex200Response productIndex()


### Example

```typescript
import {
    ProductApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductApi(configuration);

const { status, data } = await apiInstance.productIndex();
```

### Parameters
This endpoint does not have any parameters.


### Return type

**ProductIndex200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | Paginated set of &#x60;ProductResource&#x60; |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **productPopularByCategory**
> ProductPopularByCategory200Response productPopularByCategory()


### Example

```typescript
import {
    ProductApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductApi(configuration);

let slug: string; // (default to undefined)

const { status, data } = await apiInstance.productPopularByCategory(
    slug
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **slug** | [**string**] |  | defaults to undefined|


### Return type

**ProductPopularByCategory200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | Array of &#x60;ProductResource&#x60; |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **productPriceDrops**
> ProductPopularByCategory200Response productPriceDrops()


### Example

```typescript
import {
    ProductApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductApi(configuration);

const { status, data } = await apiInstance.productPriceDrops();
```

### Parameters
This endpoint does not have any parameters.


### Return type

**ProductPopularByCategory200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | Array of &#x60;ProductResource&#x60; |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **productPriceHistory**
> ProductPriceHistory200Response productPriceHistory()


### Example

```typescript
import {
    ProductApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductApi(configuration);

let slug: string; // (default to undefined)

const { status, data } = await apiInstance.productPriceHistory(
    slug
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **slug** | [**string**] |  | defaults to undefined|


### Return type

**ProductPriceHistory200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | Array of &#x60;PriceHistoryPointResource&#x60; |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **productSearch**
> ProductSearch200Response productSearch()

⚠️ Cannot generate request documentation: Undefined array key \"params\"

### Example

```typescript
import {
    ProductApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductApi(configuration);

let q: string; //Search query (optional) (default to undefined)
let brand: Array<string>; //Filter results by brand (optional) (default to undefined)
let storage: Array<string>; //Filter results by storage (optional) (default to undefined)
let category_id: Array<string>; //Filter results by category_id (optional) (default to undefined)
let color: Array<string>; //Filter results by color (optional) (default to undefined)
let ram: Array<string>; //Filter results by ram (optional) (default to undefined)
let screen_size: Array<string>; //Filter results by screen_size (optional) (default to undefined)
let material: Array<string>; //Filter results by material (optional) (default to undefined)
let processor: Array<string>; //Filter results by processor (optional) (default to undefined)
let size: Array<string>; //Filter results by size (optional) (default to undefined)
let lowest_price: Array<string>; //Filter results by lowest_price (optional) (default to undefined)
let is_active: Array<string>; //Filter results by is_active (optional) (default to undefined)
let sort: Array<string>; //Sort results. Available fields: lowest_price, view_count, created_at, name. Example: price:asc (optional) (default to undefined)
let price_min: number; //Minimum price filter (optional) (default to undefined)
let price_max: number; //Maximum price filter (optional) (default to undefined)
let page: number; //Page number for pagination (default: 1) (optional) (default to undefined)
let per_page: number; //Number of items per page (12-48, default: 24) (optional) (default to undefined)

const { status, data } = await apiInstance.productSearch(
    q,
    brand,
    storage,
    category_id,
    color,
    ram,
    screen_size,
    material,
    processor,
    size,
    lowest_price,
    is_active,
    sort,
    price_min,
    price_max,
    page,
    per_page
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **q** | [**string**] | Search query | (optional) defaults to undefined|
| **brand** | **Array&lt;string&gt;** | Filter results by brand | (optional) defaults to undefined|
| **storage** | **Array&lt;string&gt;** | Filter results by storage | (optional) defaults to undefined|
| **category_id** | **Array&lt;string&gt;** | Filter results by category_id | (optional) defaults to undefined|
| **color** | **Array&lt;string&gt;** | Filter results by color | (optional) defaults to undefined|
| **ram** | **Array&lt;string&gt;** | Filter results by ram | (optional) defaults to undefined|
| **screen_size** | **Array&lt;string&gt;** | Filter results by screen_size | (optional) defaults to undefined|
| **material** | **Array&lt;string&gt;** | Filter results by material | (optional) defaults to undefined|
| **processor** | **Array&lt;string&gt;** | Filter results by processor | (optional) defaults to undefined|
| **size** | **Array&lt;string&gt;** | Filter results by size | (optional) defaults to undefined|
| **lowest_price** | **Array&lt;string&gt;** | Filter results by lowest_price | (optional) defaults to undefined|
| **is_active** | **Array&lt;string&gt;** | Filter results by is_active | (optional) defaults to undefined|
| **sort** | **Array&lt;string&gt;** | Sort results. Available fields: lowest_price, view_count, created_at, name. Example: price:asc | (optional) defaults to undefined|
| **price_min** | [**number**] | Minimum price filter | (optional) defaults to undefined|
| **price_max** | [**number**] | Maximum price filter | (optional) defaults to undefined|
| **page** | [**number**] | Page number for pagination (default: 1) | (optional) defaults to undefined|
| **per_page** | [**number**] | Number of items per page (12-48, default: 24) | (optional) defaults to undefined|


### Return type

**ProductSearch200Response**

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

# **productShow**
> ProductShow200Response productShow()


### Example

```typescript
import {
    ProductApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductApi(configuration);

let slug: string; // (default to undefined)

const { status, data } = await apiInstance.productShow(
    slug
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **slug** | [**string**] |  | defaults to undefined|


### Return type

**ProductShow200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | &#x60;ProductDetailResource&#x60; |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **productTopDiscounts**
> ProductIndex200Response productTopDiscounts()


### Example

```typescript
import {
    ProductApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductApi(configuration);

let page: number; //Page number for pagination (default: 1) (optional) (default to undefined)
let per_page: number; //Number of items per page (12-48, default: 24) (optional) (default to undefined)

const { status, data } = await apiInstance.productTopDiscounts(
    page,
    per_page
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **page** | [**number**] | Page number for pagination (default: 1) | (optional) defaults to undefined|
| **per_page** | [**number**] | Number of items per page (12-48, default: 24) | (optional) defaults to undefined|


### Return type

**ProductIndex200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | Paginated set of &#x60;ProductResource&#x60; |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **productTrending**
> ProductIndex200Response productTrending()


### Example

```typescript
import {
    ProductApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new ProductApi(configuration);

let page: number; //Page number for pagination (default: 1) (optional) (default to undefined)
let per_page: number; //Number of items per page (12-48, default: 24) (optional) (default to undefined)

const { status, data } = await apiInstance.productTrending(
    page,
    per_page
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **page** | [**number**] | Page number for pagination (default: 1) | (optional) defaults to undefined|
| **per_page** | [**number**] | Number of items per page (12-48, default: 24) | (optional) defaults to undefined|


### Return type

**ProductIndex200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | Paginated set of &#x60;ProductResource&#x60; |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

