# AuthApi

All URIs are relative to *http://localhost*

|Method | HTTP request | Description|
|------------- | ------------- | -------------|
|[**authForgotPassword**](#authforgotpassword) | **POST** /forgot-password | |
|[**authLogin**](#authlogin) | **POST** /login | |
|[**authLogout**](#authlogout) | **POST** /logout | |
|[**authRegister**](#authregister) | **POST** /register | |
|[**authResetPassword**](#authresetpassword) | **POST** /reset-password | |
|[**authUpdateEmail**](#authupdateemail) | **PUT** /user/email | |
|[**authUpdatePassword**](#authupdatepassword) | **PUT** /user/password | |
|[**authUpdatePhone**](#authupdatephone) | **PUT** /user/phone | |
|[**authUser**](#authuser) | **GET** /user | |

# **authForgotPassword**
> AuthForgotPassword200Response authForgotPassword(forgot_password_request)


### Example

```typescript
import {
    AuthApi,
    Configuration,
    ForgotPasswordRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

let forgot_password_request: ForgotPasswordRequest; //

const { status, data } = await apiInstance.authForgotPassword(
    forgot_password_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **forgot_password_request** | **ForgotPasswordRequest**|  | |


### Return type

**AuthForgotPassword200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** |  |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **authLogin**
> AuthLogin200Response authLogin(login_request)


### Example

```typescript
import {
    AuthApi,
    Configuration,
    LoginRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

let login_request: LoginRequest; //

const { status, data } = await apiInstance.authLogin(
    login_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **login_request** | **LoginRequest**|  | |


### Return type

**AuthLogin200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** |  |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **authLogout**
> AuthLogout200Response authLogout()


### Example

```typescript
import {
    AuthApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

const { status, data } = await apiInstance.authLogout();
```

### Parameters
This endpoint does not have any parameters.


### Return type

**AuthLogout200Response**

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

# **authRegister**
> AuthRegister201Response authRegister(register_request)


### Example

```typescript
import {
    AuthApi,
    Configuration,
    RegisterRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

let register_request: RegisterRequest; //

const { status, data } = await apiInstance.authRegister(
    register_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **register_request** | **RegisterRequest**|  | |


### Return type

**AuthRegister201Response**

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

# **authResetPassword**
> AuthResetPassword200Response authResetPassword(reset_password_request)


### Example

```typescript
import {
    AuthApi,
    Configuration,
    ResetPasswordRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

let reset_password_request: ResetPasswordRequest; //

const { status, data } = await apiInstance.authResetPassword(
    reset_password_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **reset_password_request** | **ResetPasswordRequest**|  | |


### Return type

**AuthResetPassword200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** |  |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **authUpdateEmail**
> AuthUser200Response authUpdateEmail(update_email_request)


### Example

```typescript
import {
    AuthApi,
    Configuration,
    UpdateEmailRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

let update_email_request: UpdateEmailRequest; //

const { status, data } = await apiInstance.authUpdateEmail(
    update_email_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **update_email_request** | **UpdateEmailRequest**|  | |


### Return type

**AuthUser200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | &#x60;UserResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **authUpdatePassword**
> AuthUpdatePassword200Response authUpdatePassword(update_password_request)


### Example

```typescript
import {
    AuthApi,
    Configuration,
    UpdatePasswordRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

let update_password_request: UpdatePasswordRequest; //

const { status, data } = await apiInstance.authUpdatePassword(
    update_password_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **update_password_request** | **UpdatePasswordRequest**|  | |


### Return type

**AuthUpdatePassword200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** |  |  -  |
|**401** | Unauthenticated |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **authUpdatePhone**
> AuthUser200Response authUpdatePhone()


### Example

```typescript
import {
    AuthApi,
    Configuration,
    UpdatePhoneRequest
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

let update_phone_request: UpdatePhoneRequest; // (optional)

const { status, data } = await apiInstance.authUpdatePhone(
    update_phone_request
);
```

### Parameters

|Name | Type | Description  | Notes|
|------------- | ------------- | ------------- | -------------|
| **update_phone_request** | **UpdatePhoneRequest**|  | |


### Return type

**AuthUser200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: application/json
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | &#x60;UserResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |
|**422** | Validation error |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

# **authUser**
> AuthUser200Response authUser()


### Example

```typescript
import {
    AuthApi,
    Configuration
} from './api';

const configuration = new Configuration();
const apiInstance = new AuthApi(configuration);

const { status, data } = await apiInstance.authUser();
```

### Parameters
This endpoint does not have any parameters.


### Return type

**AuthUser200Response**

### Authorization

No authorization required

### HTTP request headers

 - **Content-Type**: Not defined
 - **Accept**: application/json


### HTTP response details
| Status code | Description | Response headers |
|-------------|-------------|------------------|
|**200** | &#x60;UserResource&#x60; |  -  |
|**401** | Unauthenticated |  -  |

[[Back to top]](#) [[Back to API list]](../README.md#documentation-for-api-endpoints) [[Back to Model list]](../README.md#documentation-for-models) [[Back to README]](../README.md)

