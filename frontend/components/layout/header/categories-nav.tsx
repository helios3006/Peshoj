'use client'

import Link from 'next/link'
import { ChevronDown } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { useCategories } from '@/lib/hooks/use-categories'

export function CategoriesNav() {
  const { data: categories } = useCategories()

  // Filter only top-level categories
  const topLevelCategories =
    categories?.filter((cat) => cat.parent_id === null) || []

  return (
    <nav className="hidden md:flex items-center gap-1">
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button variant="ghost" className="gap-1">
            Categories
            <ChevronDown className="h-4 w-4" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="start" className="w-48">
          <DropdownMenuItem asChild>
            <Link href="/categories" className="font-medium">
              All Categories
            </Link>
          </DropdownMenuItem>
          <DropdownMenuSeparator />
          {topLevelCategories.map((category) => (
            <DropdownMenuItem key={category.id} asChild>
              <Link href={`/categories/${category.slug}`}>{category.name}</Link>
            </DropdownMenuItem>
          ))}
        </DropdownMenuContent>
      </DropdownMenu>
    </nav>
  )
}
