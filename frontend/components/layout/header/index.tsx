import { Logo } from './logo'
import { KategoriteMenu } from './categories-nav'
import { AuthButtons } from './auth-buttons'
import { MobileMenu } from './mobile-menu'
import { ThemeToggle } from '@/components/ui/theme-toggle'
import { LanguageToggle } from '@/components/ui/language-toggle'
import { HeaderSearch } from './header-search'

export function Header() {
  return (
    <header className="sticky top-0 z-[100] w-full border-b border-border/40 bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
      <div className="container mx-auto px-4">
        {/* Row 1: Logo | Kategorite | Search | Auth */}
        <div className="flex h-16 items-center gap-4">
          <Logo />
          <ThemeToggle />
          <KategoriteMenu />
          <HeaderSearch />
          <div className="flex items-center gap-1 shrink-0 ml-auto">
            <LanguageToggle />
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
export { HeaderSearch } from './header-search'
