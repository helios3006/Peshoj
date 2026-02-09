import { Package, Store, Users, TrendingDown } from 'lucide-react'

const stats = [
  {
    icon: Package,
    value: '50,000+',
    label: 'Products Tracked',
  },
  {
    icon: Store,
    value: '500+',
    label: 'Retailers',
  },
  {
    icon: Users,
    value: '100K+',
    label: 'Happy Users',
  },
  {
    icon: TrendingDown,
    value: '€2.5M',
    label: 'Saved This Month',
  },
]

export function StatisticsSection() {
  return (
    <section className="py-10 md:py-12">
      <div className="container mx-auto px-4">
        <div className="bg-gradient-to-r from-primary to-primary/80 rounded-3xl p-8 md:p-12">
          <div className="grid grid-cols-2 md:grid-cols-4 gap-8">
            {stats.map((stat) => {
              const Icon = stat.icon
              return (
                <div key={stat.label} className="text-center">
                  <div className="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 mb-4">
                    <Icon className="h-6 w-6 text-white" />
                  </div>
                  <p className="text-3xl md:text-4xl font-bold text-white mb-1">
                    {stat.value}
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
