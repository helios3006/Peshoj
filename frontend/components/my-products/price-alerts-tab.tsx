'use client'

import Link from 'next/link'
import Image from 'next/image'
import { useTranslations } from 'next-intl'
import { Bell } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { formatPrice, resolveImageUrl } from '@/lib/utils'
import { useUser } from '@/lib/hooks/use-auth'
import { usePriceAlerts } from '@/lib/hooks/use-price-alerts'
import { useAuthModal } from '@/components/providers/auth-modal-provider'

const PREVIEW_COUNT = 4

export function PriceAlertsTab({ onClose }: { onClose: () => void }) {
  const { data: user } = useUser()
  const { data: alerts, isLoading } = usePriceAlerts()
  const { open: openAuthModal } = useAuthModal()
  const t = useTranslations('priceAlerts')

  if (!user) {
    return (
      <div className="flex flex-col items-center justify-center gap-3 py-10 text-center">
        <Bell className="h-10 w-10 text-muted-foreground/30" />
        <p className="text-sm text-muted-foreground">
          {t('loginToView')}
        </p>
        <Button size="sm" onClick={openAuthModal}>
          {t('login')}
        </Button>
      </div>
    )
  }

  if (isLoading) {
    return (
      <div className="space-y-3 py-2">
        {Array.from({ length: 3 }).map((_, i) => (
          <div key={i} className="h-14 rounded-lg bg-muted animate-pulse" />
        ))}
      </div>
    )
  }

  if (!alerts?.length) {
    return (
      <div className="flex flex-col items-center justify-center gap-3 py-10 text-center">
        <Bell className="h-10 w-10 text-muted-foreground/30" />
        <p className="text-sm text-muted-foreground">{t('empty')}</p>
        <Link
          href="/price-alerts"
          onClick={onClose}
          className="text-sm font-medium text-primary hover:underline"
        >
          {t('goToAlertsPage')}
        </Link>
      </div>
    )
  }

  const preview = alerts.slice(0, PREVIEW_COUNT)

  return (
    <div>
      <div className="space-y-2">
        {preview.map((alert) => {
          const product = alert.product
          if (!product) return null
          const primaryImage =
            product.images?.find((img) => img.is_primary) ?? product.images?.[0]
          const imageUrl = resolveImageUrl(primaryImage?.url as unknown as string)

          return (
            <Link
              key={alert.id}
              href={`/product/${product.slug}`}
              onClick={onClose}
              className="flex items-center gap-3 rounded-lg p-2 hover:bg-accent transition-colors"
            >
              <div className="relative h-10 w-10 shrink-0 rounded-md bg-muted overflow-hidden">
                {imageUrl && (
                  <Image
                    src={imageUrl}
                    alt={product.name}
                    fill
                    className="object-contain p-1"
                    sizes="40px"
                  />
                )}
              </div>
              <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium">{product.name}</p>
                <p className="text-sm text-muted-foreground">
                  {t('upTo', { price: `${formatPrice(alert.target_price)} L` })}
                </p>
              </div>
            </Link>
          )
        })}
      </div>

      <Link
        href="/price-alerts"
        onClick={onClose}
        className="mt-3 flex items-center justify-center text-sm font-medium text-primary hover:underline"
      >
        {t('viewAllCount', { count: alerts.length })}
      </Link>
    </div>
  )
}
