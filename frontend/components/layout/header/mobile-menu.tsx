'use client'

import Link from 'next/link'
import { useState } from 'react'
import { useTranslations } from 'next-intl'
import { Menu } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Sheet, SheetContent, SheetTrigger } from '@/components/ui/sheet'
import { useUser } from '@/lib/hooks/use-auth'
import { useCategories } from '@/lib/hooks/use-categories'

export function MobileMenu() {
  const [open, setOpen] = useState(false)
  const { data: user } = useUser()
  const { data: categories, isLoading } = useCategories()
  const t = useTranslations('header')

  const topLevelCategories =
    categories?.filter((cat) => cat.parent_id === null) || []

  return (
    <Sheet open={open} onOpenChange={setOpen}>
      <SheetTrigger asChild className="md:hidden">
        <Button variant="ghost" size="icon">
          <Menu className="h-5 w-5" />
          <span className="sr-only">{t('toggleMenu')}</span>
        </Button>
      </SheetTrigger>
      <SheetContent side="right" className="w-80">
        <nav className="flex flex-col gap-4 mt-8">
          <h3 className="text-sm font-medium text-muted-foreground">
            {t('categories')}
          </h3>
          <Link
            href="/categories"
            onClick={() => setOpen(false)}
            className="text-lg font-bold hover:text-primary transition-colors"
          >
            {t('allCategories')}
          </Link>
          {isLoading ? (
            <div className="text-sm text-muted-foreground">{t('loading')}</div>
          ) : (
            topLevelCategories.map((category) => (
              <Link
                key={category.id}
                href={`/categories/${category.slug}`}
                onClick={() => setOpen(false)}
                className="text-lg font-medium hover:text-primary transition-colors"
              >
                {category.name}
              </Link>
            ))
          )}
          {!user && (
            <>
              <div className="my-4 border-t" />
              <Link
                href="/login"
                onClick={() => setOpen(false)}
                className="text-lg font-medium hover:text-primary transition-colors"
              >
                {t('login')}
              </Link>
            </>
          )}
        </nav>
      </SheetContent>
    </Sheet>
  )
}
