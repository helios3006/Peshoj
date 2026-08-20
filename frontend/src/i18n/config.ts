/**
 * Locale configuration shared by the server-side i18n setup, the language
 * switcher, and the API client.
 *
 * Albanian is the canonical language and the default. The locale is carried
 * in a cookie rather than a URL segment, so every route stays at its current
 * path when the language changes and no `[locale]` restructuring is needed.
 */
export const locales = ['sq', 'en'] as const

export type Locale = (typeof locales)[number]

export const defaultLocale: Locale = 'sq'

export const LOCALE_COOKIE = 'NEXT_LOCALE'

/** A year: the choice should outlive the session that made it. */
export const LOCALE_COOKIE_MAX_AGE = 60 * 60 * 24 * 365

export function isLocale(value: unknown): value is Locale {
  return typeof value === 'string' && locales.includes(value as Locale)
}

/** Narrows an untrusted cookie value to a supported locale. */
export function resolveLocale(value: string | undefined | null): Locale {
  return isLocale(value) ? value : defaultLocale
}

export const localeLabels: Record<Locale, { short: string; full: string }> = {
  sq: { short: 'SQ', full: 'Shqip' },
  en: { short: 'EN', full: 'English' },
}
