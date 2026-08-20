'use client'

import { useState } from 'react'
import Link from 'next/link'
import { useTranslations } from 'next-intl'
import Image from 'next/image'
import { Bell, Pencil, Trash2 } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { cn, formatPrice, resolveImageUrl } from '@/lib/utils'
import { useDeletePriceAlert } from '@/lib/hooks/use-price-alerts'
import { PriceAlertEditModal } from '@/components/price-alerts/price-alert-edit-modal'
import type { PriceAlertResource } from '@/src/api/generated'

export function PriceAlertCard({ alert }: { alert: PriceAlertResource }) {
  const t = useTranslations('priceAlerts')
  const deleteMutation = useDeletePriceAlert()
  const [editOpen, setEditOpen] = useState(false)
  const product = alert.product

  if (!product) return null

  const primaryImage =
    product.images?.find((img) => img.is_primary) ?? product.images?.[0]
  const imageUrl = resolveImageUrl(primaryImage?.url as unknown as string)

  const availablePrices = (product.prices ?? []).filter((p) => p.is_available)
  const currentLowest = availablePrices.length
    ? Math.min(...availablePrices.map((p) => Number(p.price)))
    : null

  const targetPrice = Number(alert.target_price)
  const targetReached = currentLowest !== null && currentLowest <= targetPrice

  return (
    <Card className="overflow-hidden border-0 bg-card">
      <CardContent className="flex items-center gap-4 p-4">
        <Link
          href={`/product/${product.slug}`}
          className="relative h-20 w-20 shrink-0 rounded-xl bg-[rgba(102,102,153,0.05)] dark:bg-gray-900/50 overflow-hidden flex items-center justify-center"
        >
          {imageUrl ? (
            <Image
              src={imageUrl}
              alt={product.name}
              fill
              className="object-contain p-2"
              sizes="80px"
            />
          ) : (
            <span className="text-2xl">📦</span>
          )}
        </Link>

        <div className="flex-1 min-w-0">
          <Link
            href={`/product/${product.slug}`}
            className="font-semibold text-sm line-clamp-2 hover:underline"
          >
            {product.name}
          </Link>

          <div className="mt-1 flex items-center gap-2 text-sm">
            <span className="text-muted-foreground">{t('targetPrice')}:</span>
            <span className="font-medium">{formatPrice(targetPrice)} L</span>
          </div>

          {currentLowest !== null && (
            <div className="mt-0.5 flex items-center gap-2 text-sm">
              <span className="text-muted-foreground">{t('currentPrice')}:</span>
              <span className={cn('font-medium', targetReached && 'text-emerald-600')}>
                {formatPrice(currentLowest)} L
              </span>
            </div>
          )}

          {targetReached && (
            <Badge className="mt-2 bg-emerald-100 dark:bg-emerald-950/80 text-emerald-600 dark:text-emerald-400 border-0 rounded-full px-2.5 py-1 text-xs font-semibold">
              <Bell className="mr-1 h-3 w-3" />
              {t('targetReached')}
            </Badge>
          )}
        </div>

        <div className="flex shrink-0 items-center gap-1">
          <Button
            variant="ghost"
            size="icon"
            className="text-muted-foreground hover:text-foreground"
            onClick={() => setEditOpen(true)}
            aria-label={t('editAlert')}
          >
            <Pencil className="h-4 w-4" />
          </Button>
          <Button
            variant="ghost"
            size="icon"
            className="text-muted-foreground hover:text-destructive"
            onClick={() => deleteMutation.mutate(alert.id)}
            disabled={deleteMutation.isPending}
            aria-label={t('deleteAlert')}
          >
            <Trash2 className="h-4 w-4" />
          </Button>
        </div>
      </CardContent>

      <PriceAlertEditModal
        open={editOpen}
        onOpenChange={setEditOpen}
        product={{ id: product.id, name: product.name, imageUrl }}
        currentPrice={currentLowest}
        alert={alert}
      />
    </Card>
  )
}
