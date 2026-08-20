import {
  AuthApi,
  BannerApi,
  CategoryApi,
  Configuration,
  PriceAlertApi,
  ProductApi,
  ProductReviewApi,
  StatisticsApi,
  StoreRegistrationApi,
  WatchlistApi,
} from './generated'
import axios from 'axios'
import { LOCALE_COOKIE, defaultLocale, isLocale } from '../i18n/config'

// Determine the correct base URL
// Server-side: use internal Docker network
// Client-side: use public URL
const getBaseURL = () => {
  // Server-side (Node.js environment)
  if (typeof window === 'undefined') {
    return process.env.API_URL_INTERNAL || 'http://backend:8000'
  }
  // Client-side (browser)
  return process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000'
}

// Create axios instance with credentials and CSRF token handling
const axiosInstance = axios.create({
  withCredentials: true,
  withXSRFToken: true, // Automatically send XSRF-TOKEN cookie as X-XSRF-TOKEN header
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
})

/**
 * The active locale, read from the same cookie next-intl uses.
 *
 * Server-side the cookie is not attached to outgoing requests automatically
 * (the SSR call is a fresh request to the Docker-internal API), so it has to
 * be read from the incoming request and forwarded explicitly.
 */
const getLocale = async (): Promise<string> => {
  if (typeof window !== 'undefined') {
    const match = document.cookie.match(
      new RegExp(`(?:^|; )${LOCALE_COOKIE}=([^;]*)`),
    )
    const value = match ? decodeURIComponent(match[1]) : undefined
    return isLocale(value) ? value : defaultLocale
  }

  try {
    const { cookies } = await import('next/headers')
    const value = (await cookies()).get(LOCALE_COOKIE)?.value
    return isLocale(value) ? value : defaultLocale
  } catch {
    // Outside a request scope (build-time prerender, background job) there is
    // no cookie to read — the canonical language is the right answer there.
    return defaultLocale
  }
}

// Request interceptor to handle CSRF token
axiosInstance.interceptors.request.use(
  async (config) => {
    // Tell the API which language to render catalog content in; the backend's
    // SetLocale middleware reads this header.
    config.headers.set('X-Locale', await getLocale())

    // Only do CSRF handling on client-side
    if (typeof window !== 'undefined') {
      // For state-changing requests, ensure CSRF cookie is set
      if (
        ['post', 'put', 'patch', 'delete'].includes(
          config.method?.toLowerCase() || '',
        )
      ) {
        const hasCsrfCookie = document.cookie.includes('XSRF-TOKEN')

        if (!hasCsrfCookie) {
          const baseURL = getBaseURL()
          await axios.get(`${baseURL}/sanctum/csrf-cookie`, {
            withCredentials: true,
          })
        }
      }
    }
    return config
  },
  (error) => Promise.reject(error),
)

// Create configuration for the generated API
// The basePath is the full URL including /api
const configuration = new Configuration({
  basePath: `${getBaseURL()}/api`,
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

export const bannersApi = new BannerApi(configuration, undefined, axiosInstance)

export const productReviewsApi = new ProductReviewApi(
  configuration,
  undefined,
  axiosInstance,
)

export const storeRegistrationApi = new StoreRegistrationApi(
  configuration,
  undefined,
  axiosInstance,
)
