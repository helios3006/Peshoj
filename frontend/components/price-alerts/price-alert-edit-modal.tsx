'use client'

import { useState } from 'react'
import Image from 'next/image'
import { useTranslations } from 'next-intl'
import { Star } from 'lucide-react'
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { cn, formatPrice, getErrorMessage } from '@/lib/utils'
import {
  useCreatePriceAlert,
  useDeletePriceAlert,
  useUpdatePriceAlert,
} from '@/lib/hooks/use-price-alerts'
import type { PriceAlertResource } from '@/src/api/generated'

type AlertMode = 'price_drop' | 'target_price'

interface PriceAlertProduct {
  id: number
  name: string
  imageUrl?: string
  rating?: string
}

interface PriceAlertEditModalProps {
  open: boolean
  onOpenChange: (open: boolean) => void
  product: PriceAlertProduct
  currentPrice: number | null
  /** Existing alert to edit, or null to create a new one for this product. */
  alert?: PriceAlertResource | null
}

/**
 * Thin shell that owns the Dialog's open state. The actual form is a
 * separate component mounted only while `open` is true, so its local state
 * (mode/target/reduction) is freshly initialized from `alert`/`currentPrice`
 * on every open via useState's lazy initializer — no effect-based
 * state-syncing needed.
 */
export function PriceAlertEditModal({
  open,
  onOpenChange,
  product,
  currentPrice,
  alert,
}: PriceAlertEditModalProps) {
  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-md">
        {open && (
          <PriceAlertEditForm
            product={product}
            currentPrice={currentPrice}
            alert={alert ?? null}
            onClose={() => onOpenChange(false)}
          />
        )}
      </DialogContent>
    </Dialog>
  )
}

interface PriceAlertEditFormProps {
  product: PriceAlertProduct
  currentPrice: number | null
  alert: PriceAlertResource | null
  onClose: () => void
}

function PriceAlertEditForm({ product, currentPrice, alert, onClose }: PriceAlertEditFormProps) {
  const createMutation = useCreatePriceAlert()
  const updateMutation = useUpdatePriceAlert()
  const deleteMutation = useDeletePriceAlert()

  const t = useTranslations('priceAlerts.modal')
  const [mode, setMode] = useState<AlertMode>(() => (alert?.alert_type as AlertMode) ?? 'price_drop')
  const [minReduction, setMinReduction] = useState(() =>
    alert?.min_price_reduction ? String(Number(alert.min_price_reduction)) : '1'
  )
  const [targetPrice, setTargetPrice] = useState(() =>
    alert?.alert_type === 'target_price' && alert.target_price
      ? String(Number(alert.target_price))
      : String(currentPrice ?? '')
  )

  const startingPrice = alert?.starting_price ? Number(alert.starting_price) : currentPrice
  const threshold =
    mode === 'price_drop'
      ? (currentPrice ?? 0) - (Number(minReduction) || 0)
      : Number(targetPrice) || 0

  const isPending = createMutation.isPending || updateMutation.isPending || deleteMutation.isPending
  const error = createMutation.error || updateMutation.error

  const isValid = mode === 'price_drop' ? Number(minReduction) > 0 : Number(targetPrice) > 0

  const handleSubmit = () => {
    if (!isValid || isPending) return

    const params = {
      alertType: mode,
      targetPrice: mode === 'target_price' ? Number(targetPrice) : undefined,
      minPriceReduction: mode === 'price_drop' ? Number(minReduction) : undefined,
    }

    if (alert) {
      updateMutation.mutate({ id: alert.id, ...params }, { onSuccess: onClose })
    } else {
      createMutation.mutate({ productId: product.id, ...params }, { onSuccess: onClose })
    }
  }

  const handleDelete = () => {
    if (!alert || isPending) return
    deleteMutation.mutate(alert.id, { onSuccess: onClose })
  }

  return (
    <>
      <DialogHeader>
        <DialogTitle>{alert ? t('editTitle') : t('createTitle')}</DialogTitle>
      </DialogHeader>

      {/* Product row */}
      <div className="flex items-center gap-3">
        <div className="relative h-14 w-14 shrink-0 rounded-lg bg-[rgba(102,102,153,0.05)] dark:bg-gray-900/50 overflow-hidden flex items-center justify-center">
          {product.imageUrl ? (
            <Image src={product.imageUrl} alt={product.name} fill className="object-contain p-1.5" sizes="56px" />
          ) : (
            <span className="text-xl">📦</span>
          )}
        </div>
        <div className="min-w-0">
          <p className="font-semibold text-sm line-clamp-2">{product.name}</p>
          {product.rating && (
            <div className="mt-0.5 flex items-center gap-1">
              <Star className="h-3.5 w-3.5 fill-amber-400 text-amber-400" />
              <span className="text-xs font-medium text-muted-foreground">{product.rating}</span>
            </div>
          )}
        </div>
      </div>

      {/* Starting price / Price now / Threshold */}
      <div className="grid grid-cols-3 gap-2 rounded-lg border border-border p-3">
        <div>
          <p className="text-xs text-muted-foreground">{t('startingPrice')}</p>
          <p className="font-bold text-sm">{startingPrice !== null ? `${formatPrice(startingPrice)} L` : '—'}</p>
        </div>
        <div>
          <p className="text-xs text-muted-foreground">{t('priceNow')}</p>
          <p className="font-bold text-sm">{currentPrice !== null ? `${formatPrice(currentPrice)} L` : '—'}</p>
        </div>
        <div>
          <p className="text-xs text-muted-foreground">{t('threshold')}</p>
          <p className="font-bold text-sm">{formatPrice(threshold)} L</p>
        </div>
      </div>

      {/* Mode selection */}
      <RadioGroup value={mode} onValueChange={(value) => setMode(value as AlertMode)} className="gap-3">
        <div
          className={cn(
            'rounded-lg border p-3 transition-colors',
            mode === 'price_drop' ? 'border-primary bg-primary/5' : 'border-border'
          )}
        >
          <div className="flex items-center gap-2">
            <RadioGroupItem value="price_drop" id="alert-mode-drop" />
            <Label htmlFor="alert-mode-drop" className="font-medium">
              {t('notifyOnDrop')}
            </Label>
          </div>
          {mode === 'price_drop' && (
            <div className="mt-3 space-y-1.5">
              <Label htmlFor="min-reduction" className="text-xs text-muted-foreground">
                {t('minReduction')}
              </Label>
              <div className="relative">
                <Input
                  id="min-reduction"
                  type="number"
                  min={1}
                  step="1"
                  value={minReduction}
                  onChange={(e) => setMinReduction(e.target.value)}
                  className="pr-8"
                />
                <span className="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-muted-foreground">
                  L
                </span>
              </div>
            </div>
          )}
        </div>

        <div
          className={cn(
            'rounded-lg border p-3 transition-colors',
            mode === 'target_price' ? 'border-primary bg-primary/5' : 'border-border'
          )}
        >
          <div className="flex items-center gap-2">
            <RadioGroupItem value="target_price" id="alert-mode-target" />
            <Label htmlFor="alert-mode-target" className="font-medium">
              {t('notifyOnTarget')}
            </Label>
          </div>
          {mode === 'target_price' && (
            <div className="mt-3 space-y-1.5">
              <Label htmlFor="target-price" className="text-xs text-muted-foreground">
                {t('targetPrice')}
              </Label>
              <div className="relative">
                <Input
                  id="target-price"
                  type="number"
                  min={1}
                  step="1"
                  value={targetPrice}
                  onChange={(e) => setTargetPrice(e.target.value)}
                  className="pr-8"
                />
                <span className="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-muted-foreground">
                  L
                </span>
              </div>
            </div>
          )}
        </div>
      </RadioGroup>

      {error && (
        <p className="text-sm text-destructive">
          {getErrorMessage(error, t('genericError'))}
        </p>
      )}

      <DialogFooter>
        <Button variant="outline" onClick={onClose} disabled={isPending}>
          {t('cancel')}
        </Button>
        <Button onClick={handleSubmit} disabled={!isValid || isPending}>
          {alert ? t('update') : t('create')}
        </Button>
      </DialogFooter>

      {alert && (
        <button
          onClick={handleDelete}
          disabled={isPending}
          className="text-sm text-center text-muted-foreground hover:text-destructive transition-colors"
        >
          {t('delete')}
        </button>
      )}
    </>
  )
}
