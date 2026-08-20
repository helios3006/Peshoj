'use client'

import { useEffect } from 'react'
import { useRouter } from 'next/navigation'
import Link from 'next/link'
import { useTranslations } from 'next-intl'
import { Bell } from 'lucide-react'
import { PriceAlertCard } from '@/components/price-alerts/price-alert-card'
import { usePriceAlerts } from '@/lib/hooks/use-price-alerts'
import { useUser } from '@/lib/hooks/use-auth'

export default function PriceAlertsPage() {
  const t = useTranslations('priceAlerts')
  const router = useRouter()
  const { data: user, isLoading: userLoading } = useUser()
  const { data: alerts, isLoading: alertsLoading } = usePriceAlerts()

  useEffect(() => {
    if (!userLoading && !user) {
      router.push('/login')
    }
  }, [user, userLoading, router])

  if (userLoading || alertsLoading) {
    return (
      <div className="container mx-auto px-4 py-8">
        <div className="h-8 w-48 bg-muted rounded animate-pulse mb-6" />
        <div className="space-y-4">
          {Array.from({ length: 4 }).map((_, i) => (
            <div key={i} className="h-28 rounded-lg bg-muted animate-pulse" />
          ))}
        </div>
      </div>
    )
  }

  if (!user) return null

  return (
    <div className="container mx-auto px-4 py-8">
      <h1 className="text-2xl font-bold mb-6">
        {t('pageTitle')}
        {!!alerts?.length && (
          <span className="ml-2 text-base font-normal text-muted-foreground">
            ({alerts.length})
          </span>
        )}
      </h1>

      {!alerts?.length ? (
        <div className="flex flex-col items-center justify-center py-24 text-center">
          <Bell className="h-16 w-16 text-muted-foreground/20 mb-4" />
          <p className="text-lg font-medium text-muted-foreground mb-2">
            {t('empty')}
          </p>
          <p className="text-sm text-muted-foreground mb-6">{t('emptyHint')}</p>
          <Link href="/" className="text-sm text-primary font-medium hover:underline">
            {t('browseProducts')}
          </Link>
        </div>
      ) : (
        <div className="space-y-4 max-w-2xl">
          {alerts.map((alert) => (
            <PriceAlertCard key={alert.id} alert={alert} />
          ))}
        </div>
      )}
    </div>
  )
}
