'use client'

import { Package, Store, Users, TrendingDown } from 'lucide-react'
import { useStatistics } from '@/lib/hooks/use-statistics'

export function StatisticsSection() {
  const { data: statsData, isLoading: loading } = useStatistics()
  const stats = statsData?.data

  const displayStats = [
    {
      icon: Package,
      value: stats?.products_count.toLocaleString() || '0',
      label: 'Products Tracked',
    },
    {
      icon: Store,
      value: stats?.stores_count.toLocaleString() || '0',
      label: 'Retailers',
    },
    {
      icon: Users,
      value: stats?.prices_compared.toLocaleString() || '0',
      label: 'Prices Compared',
    },
    {
      icon: TrendingDown,
      value: `$${'0'}`,
      label: 'Average Savings',
    },
  ]

  return (
    <section className="py-10 md:py-12">
      <div className="container mx-auto px-4">
        <div className="bg-gradient-to-r from-primary to-primary/80 rounded-3xl p-8 md:p-12">
          <div className="grid grid-cols-2 md:grid-cols-4 gap-8">
            {displayStats.map((stat) => {
              const Icon = stat.icon
              return (
                <div key={stat.label} className="text-center">
                  <div className="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 mb-4">
                    <Icon className="h-6 w-6 text-white" />
                  </div>
                  <p className="text-3xl md:text-4xl font-bold text-white mb-1">
                    {loading ? '...' : stat.value}
                  </p>
                  <p className="text-sm text-white/80">{stat.label}</p>
                </div>
              )
            })}
          </div>
        </div>
      </div>
    </section>
  )
}
