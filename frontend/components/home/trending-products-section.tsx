import Link from 'next/link'
import { ArrowRight, TrendingUp } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'

// Mock data - in production this would come from API
const trendingProducts = [
  {
    id: 1,
    name: 'iPhone 15 Pro Max 256GB',
    category: 'IT',
    lowestPrice: 1099,
    highestPrice: 1299,
    image: '📱',
    stores: 12,
    trend: '+15%',
  },
  {
    id: 2,
    name: 'Samsung 65" OLED TV',
    category: 'Electrodomestics',
    lowestPrice: 1499,
    highestPrice: 1899,
    image: '📺',
    stores: 8,
    trend: '+23%',
  },
  {
    id: 3,
    name: 'Nike Air Force 1 White',
    category: 'Clothes',
    lowestPrice: 89,
    highestPrice: 120,
    image: '👟',
    stores: 15,
    trend: '+8%',
  },
  {
    id: 4,
    name: 'The Ordinary Niacinamide Serum',
    category: 'Skincare',
    lowestPrice: 6,
    highestPrice: 12,
    image: '🧴',
    stores: 20,
    trend: '+45%',
  },
]

export function TrendingProductsSection() {
  return (
    <section className="py-10 md:py-14">
      <div className="container mx-auto px-4">
        <div className="flex items-center justify-between mb-8">
          <div>
            <div className="flex items-center gap-2 text-primary mb-2">
              <TrendingUp className="h-5 w-5" />
              <span className="text-sm font-medium">Trending Now</span>
            </div>
            <h2 className="text-3xl md:text-4xl font-bold">
              Most Searched Products
            </h2>
          </div>
          <Button variant="ghost" className="hidden sm:flex gap-2" asChild>
            <Link href="/trending">
              View all
              <ArrowRight className="h-4 w-4" />
            </Link>
          </Button>
        </div>

        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {trendingProducts.map((product) => (
            <Link key={product.id} href={`/product/${product.id}`}>
              <Card className="group h-full transition-all duration-300 hover:shadow-lg hover:-translate-y-1">
                <CardContent className="p-4">
                  <div className="aspect-square rounded-xl bg-muted/50 flex items-center justify-center mb-4 text-6xl">
                    {product.image}
                  </div>

                  <div className="flex items-center justify-between mb-2">
                    <Badge variant="secondary" className="text-xs">
                      {product.category}
                    </Badge>
                    <span className="text-xs text-green-600 font-medium flex items-center gap-1">
                      <TrendingUp className="h-3 w-3" />
                      {product.trend}
                    </span>
                  </div>

                  <h3 className="font-medium line-clamp-2 mb-2 group-hover:text-primary transition-colors">
                    {product.name}
                  </h3>

                  <div className="flex items-baseline gap-2">
                    <span className="text-xl font-bold text-primary">
                      €{product.lowestPrice}
                    </span>
                    <span className="text-sm text-muted-foreground line-through">
                      €{product.highestPrice}
                    </span>
                  </div>

                  <p className="text-xs text-muted-foreground mt-2">
                    Compare {product.stores} stores
                  </p>
                </CardContent>
              </Card>
            </Link>
          ))}
        </div>

        <div className="mt-6 sm:hidden">
          <Button variant="outline" className="w-full gap-2" asChild>
            <Link href="/trending">
              View all trending
              <ArrowRight className="h-4 w-4" />
            </Link>
          </Button>
        </div>
      </div>
    </section>
  )
}
