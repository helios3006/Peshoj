import Link from 'next/link'
import { Card, CardContent } from '@/components/ui/card'
import {
  Monitor,
  Shirt,
  Sparkles,
  Heart,
  Home,
  Refrigerator,
  Smartphone,
  Headphones,
  Camera,
  Watch,
  Gamepad2,
  Book,
  LucideIcon,
  Computer,
  HardDrive,
  Wifi,
} from 'lucide-react'
import { CategoryResource } from '@/src/api/generated'

// Map icon names to Lucide icons
const iconMap: Record<string, LucideIcon> = {
  home: Home,
  monitor: Monitor,
  computer: Computer,
  refrigerator: Refrigerator,
  shirt: Shirt,
  heart: Heart,
  sparkles: Sparkles,
  smartphone: Smartphone,
  headphones: Headphones,
  camera: Camera,
  watch: Watch,
  gamepad2: Gamepad2,
  book: Book,
  harddrive: HardDrive,
  wifi: Wifi,
}

interface SubcategoryCardProps {
  subcategory: CategoryResource
}

export function SubcategoryCard({ subcategory }: SubcategoryCardProps) {
  const Icon = iconMap[subcategory.icon?.toLowerCase() || 'monitor'] || Monitor
  const childrenCount = subcategory.children?.length || 0

  return (
    <Card className="overflow-hidden hover:shadow-md transition-shadow border-border/50 dark:border-border bg-card dark:bg-card">
      <CardContent className="p-0">
        {/* Category Image/Icon */}
        <Link href={`/categories/${subcategory.slug}`}>
          <div className="aspect-video bg-gray-50 dark:bg-gray-900/50 flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-900 transition-colors">
            <Icon className="h-16 w-16 text-muted-foreground" />
          </div>
        </Link>

        {/* Category Content */}
        <div className="p-6">
          <h3 className="font-semibold text-lg mb-4">
            <Link
              href={`/categories/${subcategory.slug}`}
              className="hover:text-primary transition-colors"
            >
              {subcategory.name}
            </Link>
          </h3>

          {/* Subcategory Links */}
          {subcategory.children && subcategory.children.length > 0 && (
            <ul className="space-y-2.5 mb-4">
              {subcategory.children.slice(0, 5).map((child) => (
                <li key={child.id}>
                  <Link
                    href={`/categories/${child.slug}`}
                    className="text-sm text-foreground hover:text-primary hover:underline transition-colors"
                  >
                    {child.name}
                  </Link>
                </li>
              ))}
            </ul>
          )}

          {/* Show All Link */}
          {childrenCount > 5 && (
            <Link
              href={`/categories/${subcategory.slug}`}
              className="text-sm text-primary hover:underline font-medium inline-flex items-center gap-1"
            >
              Show all ({childrenCount})
            </Link>
          )}
        </div>
      </CardContent>
    </Card>
  )
}
