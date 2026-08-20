import { getRequestConfig } from 'next-intl/server'
import { cookies } from 'next/headers'
import { LOCALE_COOKIE, resolveLocale } from './config'

/**
 * Resolves the active locale per request from the language cookie.
 *
 * There is no `[locale]` URL segment, so the cookie is the only source of
 * truth — an unset or tampered cookie resolves to Albanian rather than
 * throwing, since a bad cookie value should never break a page render.
 */
export default getRequestConfig(async () => {
  const cookieStore = await cookies()
  const locale = resolveLocale(cookieStore.get(LOCALE_COOKIE)?.value)

  return {
    locale,
    messages: (await import(`../../messages/${locale}.json`)).default,
  }
})
