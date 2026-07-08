'use client'

import { useState } from 'react'
import Link from 'next/link'
import {
  Menu,
  ChevronDown,
  Refrigerator,
  Laptop,
  Shirt,
  HeartPulse,
  Sparkles,
  type LucideIcon,
} from 'lucide-react'
import { usePathname } from 'next/navigation'

const CATEGORY_TREE: {
  name: string
  slug: string
  icon: LucideIcon
  children: { name: string; slug: string }[]
}[] = [
  {
    name: 'Elektroshtepiake',
    slug: 'elektroshtepiake',
    icon: Refrigerator,
    children: [
      { name: 'Aspiratore', slug: 'aspiratore' },
      { name: 'Boliere', slug: 'boliere' },
      { name: 'Elektroshtepiake te Vogla', slug: 'elektroshtepiake-te-vogla' },
      { name: 'Fshesa me Korent', slug: 'fshesa-me-korent' },
      { name: 'Hekurosje', slug: 'hekurosje' },
      { name: 'Kondicioner', slug: 'kondicioner' },
      { name: 'Lavastovilje', slug: 'lavastovilje' },
      { name: 'Makine Qethje', slug: 'makine-qethje' },
      { name: 'Pajisje Ftohjeje', slug: 'pajisje-ftohjeje' },
      { name: 'Pajisje Gatimi', slug: 'pajisje-gatimi' },
      { name: 'Pajisje Larese & Tharese', slug: 'pajisje-larese-tharese' },
    ],
  },
  {
    name: 'Elektronike',
    slug: 'elektronike',
    icon: Laptop,
    children: [
      { name: 'Bokse muzike', slug: 'bokse-muzike' },
      { name: 'Dron', slug: 'dron' },
      { name: 'Gaming', slug: 'gaming' },
      { name: 'Kamera', slug: 'kamera' },
      { name: 'Kompjutera', slug: 'kompjutera' },
      { name: 'Kufje', slug: 'kufje' },
      { name: 'Laptopa', slug: 'laptop' },
      { name: 'Pajisje Rrjeti', slug: 'pajisje-rrjeti' },
      { name: 'Printer & Scanner', slug: 'printer-scanner' },
      { name: 'Scooters', slug: 'scooters' },
      { name: 'Smart Watches', slug: 'smart-watches' },
      { name: 'Tableta', slug: 'tableta' },
      { name: 'Telefona', slug: 'telefona' },
      { name: 'Televizor', slug: 'televizor' },
    ],
  },
  {
    name: 'Kepuce dhe Veshje',
    slug: 'kepuce-dhe-veshje',
    icon: Shirt,
    children: [
      { name: 'Femije', slug: 'femije' },
      { name: 'Femra', slug: 'femra' },
      { name: 'Meshkuj', slug: 'meshkuj' },
    ],
  },
  {
    name: 'Shendeti',
    slug: 'shendeti',
    icon: HeartPulse,
    children: [],
  },
  {
    name: 'Bukuria',
    slug: 'bukuria',
    icon: Sparkles,
    children: [
      { name: 'Farmaci', slug: 'farmaci' },
      { name: 'Floket', slug: 'floket' },
      { name: 'Fytyra', slug: 'fytyra' },
      { name: 'Makeup', slug: 'makeup' },
      { name: 'Mbrojtje nga dielli', slug: 'mbrojtje-nga-dielli' },
      { name: 'Nena dhe femija', slug: 'nena-dhe-femija' },
      { name: 'Suplemente-Vitamina', slug: 'suplemente-vitamina' },
      { name: 'Trupi', slug: 'trupi' },
    ],
  },
]

export function CategoriesNav() {
  const pathname = usePathname()
  const [open, setOpen] = useState(false)

  return (
    <nav className="hidden md:block w-full border-b border-border/40 bg-background/95 backdrop-blur relative z-50">
      <div className="container mx-auto px-4 flex items-center justify-center gap-2">
      {/* Kategorite mega-menu trigger */}
      <div
        className="relative flex items-center self-stretch"
        onMouseEnter={() => setOpen(true)}
        onMouseLeave={() => setOpen(false)}
      >
        <button className="flex items-center gap-1.5 px-3 py-3 text-sm font-medium hover:text-primary transition-colors whitespace-nowrap shrink-0">
          <Menu className="h-4 w-4" />
          Kategorite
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
                  {parent.name}
                </Link>
                <div className="space-y-1">
                  {parent.children.map((child) => (
                    <Link
                      key={child.slug}
                      href={`/categories/${child.slug}`}
                      className="block text-xs text-muted-foreground hover:text-primary transition-colors py-0.5"
                    >
                      {child.name}
                    </Link>
                  ))}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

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
            {category.name}
          </Link>
        )
      })}
      </div>
    </nav>
  )
}
