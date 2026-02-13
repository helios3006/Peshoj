import React from 'react'
import { Package, Store, Users, TrendingDown } from 'lucide-react'

const StatisticsSkeleton = () => {
  const displayStats = [
    { icon: Package, label: 'Products Tracked' },
    { icon: Store, label: 'Retailers' },
    { icon: Users, label: 'Prices Compared' },
    { icon: TrendingDown, label: 'Average Savings' },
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
                  <div className="h-10 w-20 mx-auto bg-white/20 animate-pulse rounded mb-1" />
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

export default StatisticsSkeleton
