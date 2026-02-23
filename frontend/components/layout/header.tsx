'use client'

import Link from 'next/link'
import { useEffect, useState } from 'react'
import { Menu, X, User, ChevronDown, LogOut } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Sheet, SheetContent, SheetTrigger } from '@/components/ui/sheet'
import { ThemeToggle } from '@/components/ui/theme-toggle'
import { useUser, useLogout } from '@/lib/hooks/use-auth'
import { useCategories } from '@/lib/hooks/use-categories'
import { useRouter } from 'next/navigation'

export function Header() {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false)
  const { data: user, isLoading } = useUser()
  const { data: categories, isLoading: categoriesLoading } = useCategories()
  const logoutMutation = useLogout()
  const router = useRouter()
  const [mounted, setMounted] = useState(false)

  useEffect(() => {
    setMounted(true)
  }, [])

  const handleLogout = () => {
    logoutMutation.mutate(undefined, {
      onSuccess: () => router.push('/'),
    })
  }

  // Filter only top-level categories (where parent_id is null)
  const topLevelCategories =
    categories?.filter((cat) => cat.parent_id === null) || []

  return (
    <header className="sticky top-0 z-50 w-full border-b border-border/40 bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
      <div className="container mx-auto px-4">
        <div className="flex h-16 items-center justify-between">
          {/* Logo */}
          <Link href="/" className="flex items-center gap-2">
            <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-primary">
              <span className="text-lg font-bold text-primary-foreground">
                P
              </span>
            </div>
            <span className="hidden text-xl font-bold sm:inline-block">
              PriceFind
            </span>
          </Link>

          <nav className="hidden md:flex items-center gap-1">
            {mounted && (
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
                  {categoriesLoading ? (
                    <DropdownMenuItem disabled>Loading...</DropdownMenuItem>
                  ) : (
                    topLevelCategories.map((category) => (
                      <DropdownMenuItem key={category.id} asChild>
                        <Link href={`/categories/${category.slug}`}>
                          {category.name}
                        </Link>
                      </DropdownMenuItem>
                    ))
                  )}
                </DropdownMenuContent>
              </DropdownMenu>
            )}
          </nav>

          {/* Auth Buttons / User Menu */}
          <div className="flex items-center gap-2">
            <ThemeToggle />
            {isLoading ? (
              <div className="h-9 w-20 animate-pulse rounded-md bg-muted" />
            ) : user && mounted ? (
              <DropdownMenu>
                <DropdownMenuTrigger asChild>
                  <Button variant="ghost" className="gap-2">
                    <User className="h-4 w-4" />
                    <span className="hidden sm:inline">{user.name}</span>
                    <ChevronDown className="h-4 w-4" />
                  </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-48">
                  <DropdownMenuItem asChild>
                    <Link href="/dashboard">Dashboard</Link>
                  </DropdownMenuItem>
                  <DropdownMenuSeparator />
                  <DropdownMenuItem
                    onClick={handleLogout}
                    className="text-destructive"
                  >
                    <LogOut className="mr-2 h-4 w-4" />
                    Logout
                  </DropdownMenuItem>
                </DropdownMenuContent>
              </DropdownMenu>
            ) : (
              <>
                <Button
                  variant="ghost"
                  asChild
                  className="hidden sm:inline-flex"
                >
                  <Link href="/login">Log in</Link>
                </Button>
                <Button asChild>
                  <Link href="/register">Sign up</Link>
                </Button>
              </>
            )}

            {/* Mobile Menu */}
            {mounted && (
              <Sheet open={mobileMenuOpen} onOpenChange={setMobileMenuOpen}>
                <SheetTrigger asChild className="md:hidden">
                  <Button variant="ghost" size="icon">
                    <Menu className="h-5 w-5" />
                    <span className="sr-only">Toggle menu</span>
                  </Button>
                </SheetTrigger>
                <SheetContent side="right" className="w-80">
                  <nav className="flex flex-col gap-4 mt-8">
                    <h3 className="text-sm font-medium text-muted-foreground">
                      Categories
                    </h3>
                    <Link
                      href="/categories"
                      onClick={() => setMobileMenuOpen(false)}
                      className="text-lg font-bold hover:text-primary transition-colors"
                    >
                      All Categories
                    </Link>
                    {categoriesLoading ? (
                      <div className="text-sm text-muted-foreground">
                        Loading...
                      </div>
                    ) : (
                      topLevelCategories.map((category) => (
                        <Link
                          key={category.id}
                          href={`/categories/${category.slug}`}
                          onClick={() => setMobileMenuOpen(false)}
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
                          onClick={() => setMobileMenuOpen(false)}
                          className="text-lg font-medium hover:text-primary transition-colors"
                        >
                          Log in
                        </Link>
                      </>
                    )}
                  </nav>
                </SheetContent>
              </Sheet>
            )}
          </div>
        </div>
      </div>
    </header>
  )
}
