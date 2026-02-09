import Link from 'next/link'
import {
  Monitor,
  Shirt,
  Sparkles,
  Heart,
  Home,
  Refrigerator,
} from 'lucide-react'

const categories = [
  {
    name: 'Home',
    href: '/category/home',
    icon: Home,
    color: 'text-slate-700 dark:text-slate-300',
    hoverColor: 'group-hover:text-primary group-hover:bg-primary/10',
  },
  {
    name: 'Electronics',
    href: '/category/electronics',
    icon: Monitor,
    color: 'text-slate-700 dark:text-slate-300',
    hoverColor: 'group-hover:text-primary group-hover:bg-primary/10',
  },
  {
    name: 'Electrodomestics',
    href: '/category/electrodomestics',
    icon: Refrigerator,
    color: 'text-slate-700 dark:text-slate-300',
    hoverColor: 'group-hover:text-primary group-hover:bg-primary/10',
  },
  {
    name: 'Clothing',
    href: '/category/clothes',
    icon: Shirt,
    color: 'text-slate-700 dark:text-slate-300',
    hoverColor: 'group-hover:text-primary group-hover:bg-primary/10',
  },
  {
    name: 'Health',
    href: '/category/wellbeing',
    icon: Heart,
    color: 'text-slate-700 dark:text-slate-300',
    hoverColor: 'group-hover:text-primary group-hover:bg-primary/10',
  },
  {
    name: 'Skincare',
    href: '/category/skincare',
    icon: Sparkles,
    color: 'text-slate-700 dark:text-slate-300',
    hoverColor: 'group-hover:text-primary group-hover:bg-primary/10',
  },
]

export function CategoriesSection() {
  return (
    <section className="py-8 md:py-12 border-b">
      <div className="container mx-auto px-4">
        <div className="flex gap-6 overflow-x-auto pb-2 scrollbar-hide justify-center">
          {categories.map((category) => {
            const Icon = category.icon
            return (
              <Link
                key={category.href}
                href={category.href}
                className="group flex flex-col items-center gap-2 min-w-[80px] transition-transform hover:scale-110 hover:-translate-y-1"
              >
                <div
                  className={`flex h-16 w-16 items-center justify-center rounded-full bg-muted/50 ${category.color} ${category.hoverColor} transition-all duration-300`}
                >
                  <Icon className="h-7 w-7" strokeWidth={1.5} />
                </div>
                <span className="text-sm font-medium text-center whitespace-nowrap group-hover:text-primary transition-colors">
                  {category.name}
                </span>
              </Link>
            )
          })}
        </div>
      </div>
    </section>
  )
}
