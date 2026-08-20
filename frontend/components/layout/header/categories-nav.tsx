'use client'

import { useState } from 'react'
import Link from 'next/link'
import {
  ChevronDown,
  Refrigerator,
  Laptop,
  Shirt,
  HeartPulse,
  Sparkles,
  type LucideIcon,
} from 'lucide-react'
import { usePathname } from 'next/navigation'
import { useTranslations } from 'next-intl'

// Slugs and icons only — the labels come from the `categories` message
// namespace, keyed by the same slug, so the mega-menu reads in the active
// language without having to fetch the (translated) category list.
const CATEGORY_TREE: {
  slug: string
  icon: LucideIcon
  children: string[]
}[] = [
  {
    slug: 'elektroshtepiake',
    icon: Refrigerator,
    children: [
      'aspiratore',
      'boliere',
      'elektroshtepiake-te-vogla',
      'fshesa-me-korent',
      'hekurosje',
      'kondicioner',
      'lavastovilje',
      'makine-qethje',
      'pajisje-ftohjeje',
      'pajisje-gatimi',
      'pajisje-larese-tharese',
    ],
  },
  {
    slug: 'elektronike',
    icon: Laptop,
    children: [
      'bokse-muzike',
      'dron',
      'gaming',
      'kamera',
      'kompjutera',
      'kufje',
      'laptop',
      'pajisje-rrjeti',
      'printer-scanner',
      'scooters',
      'smart-watches',
      'tableta',
      'telefona',
      'televizor',
    ],
  },
  {
    slug: 'kepuce-dhe-veshje',
    icon: Shirt,
    children: ['femije', 'femra', 'meshkuj'],
  },
  {
    slug: 'shendeti',
    icon: HeartPulse,
    children: [],
  },
  {
    slug: 'bukuria',
    icon: Sparkles,
    children: [
      'farmaci',
      'floket',
      'fytyra',
      'makeup',
      'mbrojtje-nga-dielli',
      'nena-dhe-femija',
      'suplemente-vitamina',
      'trupi',
    ],
  },
]

export function KategoriteMenu() {
  const [open, setOpen] = useState(false)
  const t = useTranslations()

  return (
    <div
      className="relative hidden md:flex items-center self-stretch"
      onMouseEnter={() => setOpen(true)}
      onMouseLeave={() => setOpen(false)}
    >
      <button className="flex items-center gap-1.5 px-3 py-3 text-sm font-medium hover:text-primary transition-colors whitespace-nowrap shrink-0">
        {t('header.categories')}
        <ChevronDown className="h-3 w-3 ml-0.5" />
      </button>

      {open && (
        <div className="absolute top-full left-0 z-[999] bg-background border border-border rounded-xl shadow-xl p-6 grid grid-cols-5 gap-6 min-w-[800px]">
          {CATEGORY_TREE.map((parent) => (
            <div key={parent.slug}>
              <Link
                href={`/categories/${parent.slug}`}
                className="block text-sm font-bold text-foreground hover:text-primary mb-2"
              >
                {t(`categories.${parent.slug}`)}
              </Link>
              <div className="space-y-1">
                {parent.children.map((child) => (
                  <Link
                    key={child}
                    href={`/categories/${child}`}
                    className="block text-xs text-muted-foreground hover:text-primary transition-colors py-0.5"
                  >
                    {t(`categories.${child}`)}
                  </Link>
                ))}
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}

export function CategoriesNav() {
  const pathname = usePathname()
  const t = useTranslations('categories')

  return (
    <nav className="hidden md:block w-full border-b border-border/40 bg-background/95 backdrop-blur relative z-50">
      <div className="container mx-auto px-4 flex items-center justify-center gap-2">
      {/* Category links with icon + label */}
      {CATEGORY_TREE.map((category) => {
        const isActive = pathname.startsWith(`/categories/${category.slug}`)
        const Icon = category.icon
        return (
          <Link
            key={category.slug}
            href={`/categories/${category.slug}`}
            className={`flex flex-col items-center justify-center gap-1.5 px-5 py-3 text-sm font-bold whitespace-nowrap transition-colors border-b-2 ${
              isActive
                ? 'border-primary text-primary'
                : 'border-transparent text-foreground/80 hover:text-primary hover:border-primary/50'
            }`}
          >
            <Icon className="h-6 w-6" />
            {t(category.slug)}
          </Link>
        )
      })}
      </div>
    </nav>
  )
}
