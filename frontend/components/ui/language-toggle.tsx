'use client'

import { useTransition } from 'react'
import { useLocale } from 'next-intl'
import { useRouter } from 'next/navigation'
import { useQueryClient } from '@tanstack/react-query'
import { Languages } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  LOCALE_COOKIE,
  LOCALE_COOKIE_MAX_AGE,
  localeLabels,
  resolveLocale,
  type Locale,
} from '@/src/i18n/config'

/**
 * Flips the site between Albanian and English.
 *
 * Only two languages exist, so this is a direct toggle rather than a dropdown
 * — one click, and the label shows the language you would switch *to*.
 */
export function LanguageToggle() {
  const locale = resolveLocale(useLocale())
  const router = useRouter()
  const queryClient = useQueryClient()
  const [isPending, startTransition] = useTransition()

  const next: Locale = locale === 'sq' ? 'en' : 'sq'

  const switchLocale = () => {
    // The cookie is read server-side by src/i18n/request.ts for UI strings and
    // forwarded to the API as X-Locale for catalog content, so setting it is
    // all that's needed — no URL changes.
    document.cookie = `${LOCALE_COOKIE}=${next};path=/;max-age=${LOCALE_COOKIE_MAX_AGE};samesite=lax`

    startTransition(() => {
      // Cached query results hold content in the previous language and their
      // keys don't include the locale, so they must be dropped or the page
      // would rehydrate the old language over the newly rendered one. This
      // covers products/categories/watchlist/price-alerts/reviews/banners —
      // all of them can embed translated product or category names. `user`
      // and `statistics` hold no locale-dependent text, so leaving them
      // cached avoids an unnecessary auth re-check (and its logged-out
      // flash) and a stats refetch on every language toggle.
      queryClient.removeQueries({
        predicate: (query) => query.queryKey[0] !== 'user' && query.queryKey[0] !== 'statistics',
      })
      router.refresh()
    })
  }

  return (
    <Button
      variant="ghost"
      size="sm"
      className="h-9 gap-1.5 px-2"
      onClick={switchLocale}
      disabled={isPending}
      aria-label={`Switch to ${localeLabels[next].full}`}
      title={localeLabels[next].full}
    >
      <Languages className="h-4 w-4" />
      <span className="text-xs font-medium">{localeLabels[next].short}</span>
    </Button>
  )
}
