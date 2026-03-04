import { Logo } from './logo'
import { CategoriesNav } from './categories-nav'
import { AuthButtons } from './auth-buttons'
import { MobileMenu } from './mobile-menu'
import { ThemeToggle } from '@/components/ui/theme-toggle'

export function Header() {
  return (
    <header className="sticky top-0 z-50 w-full border-b border-border/40 bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
      <div className="container mx-auto px-4">
        <div className="flex h-16 items-center justify-between">
          <Logo />
          
          <CategoriesNav />

          <div className="flex items-center gap-2">
            <ThemeToggle />
            <AuthButtons />
            <MobileMenu />
          </div>
        </div>
      </div>
    </header>
  )
}

export { Logo } from './logo'
export { CategoriesNav } from './categories-nav'
export { AuthButtons } from './auth-buttons'
export { MobileMenu } from './mobile-menu'
