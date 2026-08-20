'use client'

import { useState } from 'react'
import { useTranslations } from 'next-intl'
import { ChevronDown, ChevronUp, Heart, Bell } from 'lucide-react'
import { cn } from '@/lib/utils'
import { WishlistTab } from './wishlist-tab'
import { PriceAlertsTab } from './price-alerts-tab'

type Tab = 'wishlist' | 'price-alerts'

export function FloatingWidget() {
  const [expanded, setExpanded] = useState(false)
  const [activeTab, setActiveTab] = useState<Tab>('wishlist')
  const t = useTranslations('myProducts')

  const close = () => setExpanded(false)

  return (
    <div className="fixed bottom-6 right-6 z-40">
      {expanded && (
        <div className="absolute bottom-full right-0 mb-2 w-80 sm:w-96 rounded-2xl border border-border bg-background shadow-xl overflow-hidden">
          <div className="flex items-center justify-between border-b border-border px-4 py-3">
            <span className="font-semibold">{t('title')}</span>
            <button
              onClick={close}
              className="text-muted-foreground hover:text-foreground"
              aria-label={t('close')}
            >
              <ChevronDown className="h-5 w-5" />
            </button>
          </div>

          <div className="flex border-b border-border">
            <button
              onClick={() => setActiveTab('wishlist')}
              className={cn(
                'flex flex-1 items-center justify-center gap-1.5 py-2.5 text-sm font-medium transition-colors',
                activeTab === 'wishlist'
                  ? 'border-b-2 border-primary text-foreground'
                  : 'text-muted-foreground hover:text-foreground'
              )}
            >
              <Heart className="h-4 w-4" />
              {t('wishlistTab')}
            </button>
            <button
              onClick={() => setActiveTab('price-alerts')}
              className={cn(
                'flex flex-1 items-center justify-center gap-1.5 py-2.5 text-sm font-medium transition-colors',
                activeTab === 'price-alerts'
                  ? 'border-b-2 border-primary text-foreground'
                  : 'text-muted-foreground hover:text-foreground'
              )}
            >
              <Bell className="h-4 w-4" />
              {t('priceAlertsTab')}
            </button>
          </div>

          <div className="max-h-[60vh] overflow-y-auto p-3">
            {activeTab === 'wishlist' ? (
              <WishlistTab onClose={close} />
            ) : (
              <PriceAlertsTab onClose={close} />
            )}
          </div>
        </div>
      )}

      <button
        onClick={() => setExpanded((v) => !v)}
        className="flex items-center gap-2 rounded-full bg-foreground px-5 py-3 text-sm font-medium text-background shadow-lg hover:opacity-90 transition-opacity"
      >
        Produktet e mia
        {expanded ? (
          <ChevronDown className="h-4 w-4" />
        ) : (
          <ChevronUp className="h-4 w-4" />
        )}
      </button>
    </div>
  )
}
