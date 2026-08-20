'use client'

import { useState } from 'react'
import { useTranslations } from 'next-intl'
import { Badge } from '@/components/ui/badge'
import { Bell, GitCompare, Star } from 'lucide-react'
import { useUser } from '@/lib/hooks/use-auth'
import { useProductPriceAlert } from '@/lib/hooks/use-price-alerts'
import { useAuthModal } from '@/components/providers/auth-modal-provider'
import { useHasMounted } from '@/lib/hooks/use-has-mounted'
import { cn } from '@/lib/utils'
import { PriceAlertEditModal } from '@/components/price-alerts/price-alert-edit-modal'

interface ProductHeaderProps {
  id: number
  name: string
  brand?: string
  model?: string
  imageUrl?: string
  currentPrice?: number | null
}

export function ProductHeader({ id, name, brand, model, imageUrl, currentPrice }: ProductHeaderProps) {
  // Generate a deterministic rating based on name hash
  const nameHash = name.split('').reduce((acc, char) => acc + char.charCodeAt(0), 0)
  const rating = (4.0 + ((nameHash * 7) % 10) / 10).toFixed(1)

  const { data: user } = useUser()
  const { open: openAuthModal } = useAuthModal()
  const { hasAlert, alert } = useProductPriceAlert(id)
  const hasMounted = useHasMounted()
  const t = useTranslations('product')
  const [alertModalOpen, setAlertModalOpen] = useState(false)

  const handleAlertTriggerClick = () => {
    if (!user) {
      openAuthModal()
      return
    }
    setAlertModalOpen(true)
  }

  const scrollToSimilar = () => {
    document.getElementById('similar-products')?.scrollIntoView({ behavior: 'smooth' })
  }

  return (
    <div className="space-y-4">
      {/* Title */}
      <h1 className="text-3xl md:text-4xl font-bold text-foreground leading-tight">
        {name}
      </h1>

      {/* Metadata Row */}
      <div className="flex flex-wrap items-center gap-4">
        {/* Brand & Model */}
        {brand && (
          <div className="flex items-center gap-2">
            <span className="text-sm text-muted-foreground">{t('brand')}:</span>
            <Badge variant="secondary" className="font-medium">
              {brand}
            </Badge>
          </div>
        )}

        {model && (
          <div className="flex items-center gap-2">
            <span className="text-sm text-muted-foreground">{t('model')}:</span>
            <Badge variant="outline" className="font-medium">
              {model}
            </Badge>
          </div>
        )}

        {/* Rating */}
        <div className="flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-border bg-card">
          <Star className="h-4 w-4 fill-amber-400 text-amber-400" />
          <span className="text-sm font-semibold text-foreground">{rating}</span>
          <span className="text-sm text-muted-foreground">/5</span>
        </div>

        {/* Price alert */}
        <button
          onClick={handleAlertTriggerClick}
          className={cn(
            'flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-border bg-card transition-colors hover:border-amber-300 dark:hover:border-amber-700',
            hasMounted && hasAlert && 'border-amber-300 dark:border-amber-700'
          )}
        >
          <Bell
            className={cn(
              'h-4 w-4',
              hasMounted && hasAlert ? 'fill-amber-400 text-amber-500' : 'text-foreground'
            )}
          />
          <span className="text-sm font-semibold text-foreground">{t('priceAlert')}</span>
        </button>

        {/* Compare */}
        <button
          onClick={scrollToSimilar}
          className="flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-border bg-card transition-colors hover:border-primary"
        >
          <GitCompare className="h-4 w-4 text-foreground" />
          <span className="text-sm font-semibold text-foreground">{t('compare')}</span>
        </button>
      </div>

      {user && (
        <PriceAlertEditModal
          open={alertModalOpen}
          onOpenChange={setAlertModalOpen}
          product={{ id, name, imageUrl, rating }}
          currentPrice={currentPrice ?? null}
          alert={alert}
        />
      )}
    </div>
  )
}
