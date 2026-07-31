'use client'

import { useMemo, useState } from 'react'
import {
  CartesianGrid,
  Line,
  LineChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { cn, formatPrice } from '@/lib/utils'
import { usePriceHistory } from '@/lib/hooks/use-products'
import { LineChart as LineChartIcon } from 'lucide-react'

interface ProductPriceHistoryProps {
  slug: string
  currentLowestPrice?: number
}

const RANGES = [
  { id: 'month', label: '1 muaj', days: 30 },
  { id: '3months', label: '3 muaj', days: 90 },
  { id: 'all', label: 'Të gjitha', days: null },
] as const

type RangeId = (typeof RANGES)[number]['id']

export function ProductPriceHistory({ slug, currentLowestPrice }: ProductPriceHistoryProps) {
  const { data, isLoading } = usePriceHistory(slug)
  const [range, setRange] = useState<RangeId>('3months')
  const [now] = useState(() => Date.now())

  const filtered = useMemo(() => {
    const points = data ?? []
    const activeRange = RANGES.find((r) => r.id === range)
    if (!activeRange?.days) return points

    const cutoff = now - activeRange.days * 24 * 60 * 60 * 1000
    return points.filter((p) => p.date && new Date(p.date).getTime() >= cutoff)
  }, [data, range, now])

  const chartData = useMemo(
    () =>
      filtered.map((p) => ({
        date: p.date ?? '',
        price: Number(p.price),
        label: p.date
          ? new Date(p.date).toLocaleDateString('sq-AL', { day: 'numeric', month: 'short' })
          : '',
      })),
    [filtered]
  )

  const lowestInRange = chartData.length > 0
    ? Math.min(...chartData.map((p) => p.price))
    : undefined

  if (isLoading) {
    return (
      <Card className="border-border">
        <CardHeader>
          <Skeleton className="h-6 w-48" />
        </CardHeader>
        <CardContent>
          <Skeleton className="h-64 w-full" />
        </CardContent>
      </Card>
    )
  }

  return (
    <Card className="border-border">
      <CardHeader>
        <CardTitle className="flex items-center gap-2">
          <LineChartIcon className="h-5 w-5" />
          Historiku i çmimit
        </CardTitle>
        <p className="text-sm text-muted-foreground">
          Grafiku tregon çmimin më të ulët të regjistruar me kalimin e kohës.
        </p>
      </CardHeader>

      <CardContent>
        {chartData.length < 2 ? (
          <p className="py-12 text-center text-sm text-muted-foreground">
            Nuk ka ende mjaftueshëm histori çmimesh për këtë produkt.
          </p>
        ) : (
          <>
            <div className="mb-4 flex gap-2">
              {RANGES.map((r) => (
                <button
                  key={r.id}
                  type="button"
                  onClick={() => setRange(r.id)}
                  className={cn(
                    'rounded-full border px-3 py-1.5 text-xs font-medium transition-colors',
                    range === r.id
                      ? 'border-foreground bg-foreground text-background'
                      : 'border-border text-muted-foreground hover:border-foreground/40'
                  )}
                >
                  {r.label}
                </button>
              ))}
            </div>

            <div className="h-64 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <LineChart data={chartData} margin={{ top: 8, right: 8, bottom: 0, left: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                  <XAxis
                    dataKey="label"
                    tick={{ fontSize: 12 }}
                    tickLine={false}
                    axisLine={false}
                    minTickGap={24}
                  />
                  <YAxis
                    tick={{ fontSize: 12 }}
                    tickLine={false}
                    axisLine={false}
                    width={56}
                    tickFormatter={(value: number) => formatPrice(value)}
                  />
                  <Tooltip
                    formatter={(value) => {
                      const numeric = Array.isArray(value) ? value[0] : value
                      return [`${formatPrice(numeric as number)} L`, 'Çmimi']
                    }}
                    contentStyle={{ fontSize: 12 }}
                  />
                  <Line
                    type="monotone"
                    dataKey="price"
                    stroke="var(--color-primary, #6366f1)"
                    strokeWidth={2}
                    dot={false}
                    activeDot={{ r: 4 }}
                  />
                </LineChart>
              </ResponsiveContainer>
            </div>

            <div className="mt-6 grid grid-cols-1 gap-4 border-t border-border pt-4 sm:grid-cols-2">
              {lowestInRange !== undefined && (
                <div>
                  <p className="text-xs text-muted-foreground">Çmimi më i ulët në periudhë</p>
                  <p className="text-xl font-bold">{formatPrice(lowestInRange)} L</p>
                </div>
              )}
              {currentLowestPrice !== undefined && (
                <div>
                  <p className="text-xs text-muted-foreground">Çmimi më i ulët tani</p>
                  <p className="text-xl font-bold text-green-600 dark:text-green-500">
                    {formatPrice(currentLowestPrice)} L
                  </p>
                </div>
              )}
            </div>
          </>
        )}
      </CardContent>
    </Card>
  )
}
