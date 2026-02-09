import Link from 'next/link'
import { ArrowRight, TrendingDown, Clock } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'

// Mock data - in production this would come from API
const priceDrops = [
  {
    id: 5,
    name: 'PlayStation 5 Digital Edition',
    oldPrice: 449,
    newPrice: 379,
    discount: 16,
    image: '🎮',
    timeAgo: '2 hours ago',
    category: 'IT',
  },
  {
    id: 6,
    name: 'Dyson V15 Detect Vacuum',
    oldPrice: 699,
    newPrice: 549,
    discount: 21,
    image: '🧹',
    timeAgo: '5 hours ago',
    category: 'Electrodomestics',
  },
  {
    id: 7,
    name: "Levi's 501 Original Jeans",
    oldPrice: 110,
    newPrice: 69,
    discount: 37,
    image: '👖',
    timeAgo: '8 hours ago',
    category: 'Clothes',
  },
  {
    id: 8,
    name: 'CeraVe Moisturizing Cream',
    oldPrice: 18,
    newPrice: 12,
    discount: 33,
    image: '🧴',
    timeAgo: '12 hours ago',
    category: 'Skincare',
  },
]

export function PriceDropsSection() {
  return (
    <section className="py-10 md:py-14 bg-muted/20">
      <div className="container mx-auto px-4">
        <div className="flex items-center justify-between mb-8">
          <div>
            <div className="flex items-center gap-2 text-green-600 mb-2">
              <TrendingDown className="h-5 w-5" />
              <span className="text-sm font-medium">Price Drops</span>
            </div>
            <h2 className="text-3xl md:text-4xl font-bold">
              Recent Price Drops
            </h2>
          </div>
          <Button variant="ghost" className="hidden sm:flex gap-2" asChild>
            <Link href="/deals">
              View all deals
              <ArrowRight className="h-4 w-4" />
            </Link>
          </Button>
        </div>

        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {priceDrops.map((product) => (
            <Link key={product.id} href={`/product/${product.id}`}>
              <Card className="group h-full transition-all duration-300 hover:shadow-lg hover:-translate-y-1 overflow-hidden">
                <CardContent className="p-4 relative">
                  {/* Discount badge */}
                  <div className="absolute top-2 right-2 z-10">
                    <Badge className="bg-green-600 hover:bg-green-600 text-white">
                      -{product.discount}%
                    </Badge>
                  </div>

                  <div className="aspect-square rounded-xl bg-muted/50 flex items-center justify-center mb-4 text-6xl">
                    {product.image}
                  </div>

                  <Badge variant="secondary" className="text-xs mb-2">
                    {product.category}
                  </Badge>

                  <h3 className="font-medium line-clamp-2 mb-2 group-hover:text-primary transition-colors">
                    {product.name}
                  </h3>

                  <div className="flex items-baseline gap-2 mb-2">
                    <span className="text-xl font-bold text-green-600">
                      €{product.newPrice}
                    </span>
                    <span className="text-sm text-muted-foreground line-through">
                      €{product.oldPrice}
                    </span>
                  </div>

                  <div className="flex items-center gap-1 text-xs text-muted-foreground">
                    <Clock className="h-3 w-3" />
                    <span>{product.timeAgo}</span>
                  </div>
                </CardContent>
              </Card>
            </Link>
          ))}
        </div>

        <div className="mt-6 sm:hidden">
          <Button variant="outline" className="w-full gap-2" asChild>
            <Link href="/deals">
              View all deals
              <ArrowRight className="h-4 w-4" />
            </Link>
          </Button>
        </div>
      </div>
    </section>
  )
}
