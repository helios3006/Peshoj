import {
  AuthApi,
  CategoryApi,
  Configuration,
  PriceAlertApi,
  ProductApi,
  StatisticsApi,
  WatchlistApi,
} from './generated'
import axios, { type AxiosInstance } from 'axios'

// Create axios instance with credentials and CSRF token handling
const axiosInstance = axios.create({
  withCredentials: true,
  withXSRFToken: true, // Automatically send XSRF-TOKEN cookie as X-XSRF-TOKEN header
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
})

// Request interceptor to handle CSRF token
axiosInstance.interceptors.request.use(
  async (config) => {
    // For state-changing requests, ensure CSRF cookie is set
    if (
      ['post', 'put', 'patch', 'delete'].includes(
        config.method?.toLowerCase() || '',
      )
    ) {
      const hasCsrfCookie = document.cookie.includes('XSRF-TOKEN')

      if (!hasCsrfCookie) {
        const baseURL =
          process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000'
        await axios.get(`${baseURL}/sanctum/csrf-cookie`, {
          withCredentials: true,
        })
      }
    }
    return config
  },
  (error) => Promise.reject(error),
)

// Create configuration for the generated API
// The basePath is the full URL including /api
const configuration = new Configuration({
  basePath: `${process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000'}/api`,
})

// Export configured API instances
export const authApi = new AuthApi(configuration, undefined, axiosInstance)

export const categoriesApi = new CategoryApi(
  configuration,
  undefined,
  axiosInstance,
)

export const productsApi = new ProductApi(
  configuration,
  undefined,
  axiosInstance,
)

export const statisticsApi = new StatisticsApi(
  configuration,
  undefined,
  axiosInstance,
)

export const watchlistApi = new WatchlistApi(
  configuration,
  undefined,
  axiosInstance,
)

export const priceAlertsApi = new PriceAlertApi(
  configuration,
  undefined,
  axiosInstance,
)
