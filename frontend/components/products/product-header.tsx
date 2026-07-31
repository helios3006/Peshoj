'use client'

import { useState } from 'react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'
import { Bell, GitCompare, Star } from 'lucide-react'
import { useUser } from '@/lib/hooks/use-auth'
import { useProductPriceAlert } from '@/lib/hooks/use-price-alerts'
import { useAuthModal } from '@/components/providers/auth-modal-provider'
import { useHasMounted } from '@/lib/hooks/use-has-mounted'
import { cn, formatPrice, getErrorMessage } from '@/lib/utils'

interface ProductHeaderProps {
  id: number
  name: string
  brand?: string
  model?: string
}

export function ProductHeader({ id, name, brand, model }: ProductHeaderProps) {
  // Generate a deterministic rating based on name hash
  const nameHash = name.split('').reduce((acc, char) => acc + char.charCodeAt(0), 0)
  const rating = (4.0 + ((nameHash * 7) % 10) / 10).toFixed(1)

  const { data: user } = useUser()
  const { open: openAuthModal } = useAuthModal()
  const { hasAlert, targetPrice: currentTargetPrice, createAlert, removeAlert, isPending, createError } = useProductPriceAlert(id)
  const hasMounted = useHasMounted()
  const [alertOpen, setAlertOpen] = useState(false)
  const [targetPrice, setTargetPrice] = useState('')

  const handleAlertTriggerClick = (e: React.MouseEvent) => {
    if (!user) {
      e.preventDefault()
      openAuthModal()
    }
  }

  const handleAlertSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    const price = Number(targetPrice)
    if (!price || price <= 0 || isPending) return
    createAlert(price, { onSuccess: () => setAlertOpen(false) })
    setTargetPrice('')
  }

  const handleRemoveAlert = () => {
    if (!isPending) removeAlert()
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
            <span className="text-sm text-muted-foreground">Brand:</span>
            <Badge variant="secondary" className="font-medium">
              {brand}
            </Badge>
          </div>
        )}

        {model && (
          <div className="flex items-center gap-2">
            <span className="text-sm text-muted-foreground">Model:</span>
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
        <Popover open={alertOpen} onOpenChange={setAlertOpen}>
          <PopoverTrigger asChild>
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
              <span className="text-sm font-semibold text-foreground">Alarm çmimi</span>
            </button>
          </PopoverTrigger>
          {user && (
            <PopoverContent className="w-64">
              {hasAlert ? (
                <div className="space-y-3">
                  <p className="text-sm font-medium">
                    Ke një alarm aktiv për {formatPrice(currentTargetPrice ?? 0)} L
                  </p>
                  <Button
                    variant="destructive"
                    size="sm"
                    className="w-full"
                    onClick={handleRemoveAlert}
                    disabled={isPending}
                  >
                    Hiq alarmin
                  </Button>
                </div>
              ) : (
                <form onSubmit={handleAlertSubmit} className="space-y-3">
                  <p className="text-sm font-medium">Vendos çmimin që dëshiron</p>
                  <Input
                    type="number"
                    min={1}
                    step="1"
                    placeholder="p.sh. 5000"
                    value={targetPrice}
                    onChange={(e) => setTargetPrice(e.target.value)}
                    autoFocus
                  />
                  {createError && (
                    <p className="text-sm text-destructive">
                      {getErrorMessage(createError, 'Diçka shkoi keq. Provo përsëri.')}
                    </p>
                  )}
                  <Button type="submit" size="sm" className="w-full" disabled={isPending}>
                    Vendos alarm
                  </Button>
                </form>
              )}
            </PopoverContent>
          )}
        </Popover>

        {/* Compare */}
        <button
          onClick={scrollToSimilar}
          className="flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-border bg-card transition-colors hover:border-primary"
        >
          <GitCompare className="h-4 w-4 text-foreground" />
          <span className="text-sm font-semibold text-foreground">Krahaso</span>
        </button>
      </div>
    </div>
  )
}
