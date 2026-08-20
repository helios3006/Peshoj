'use client'

import Link from 'next/link'
import { useTranslations } from 'next-intl'
import { User, ChevronDown, LogOut, Settings, Heart, Sparkles } from 'lucide-react'
import type { LucideIcon } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { useUser, useLogout } from '@/lib/hooks/use-auth'
import { useWatchlist } from '@/lib/hooks/use-watchlist'
import { useAuthModal } from '@/components/providers/auth-modal-provider'
import { useRouter } from 'next/navigation'

function NavIconButton({
  icon: Icon,
  label,
  onClick,
}: {
  icon: LucideIcon
  label: string
  onClick?: () => void
}) {
  return (
    <Button
      variant="ghost"
      size="sm"
      onClick={onClick}
      className="hidden sm:flex flex-col items-center gap-0.5 h-auto py-1 px-2 min-w-[52px]"
    >
      <Icon className="h-5 w-5" />
      <span className="text-[10px] leading-none">{label}</span>
    </Button>
  )
}

function WishlistButton() {
  const { data: watchlist } = useWatchlist()
  const t = useTranslations('header')

  return (
    <Link
      href="/wishlist"
      className="hidden sm:flex flex-col items-center gap-0.5 h-auto py-1 px-2 min-w-[52px] relative rounded-md text-sm font-medium hover:bg-accent hover:text-accent-foreground transition-colors"
    >
      <Heart className={`h-5 w-5 ${watchlist?.length ? 'fill-rose-500 text-rose-500' : ''}`} />
      <span className="text-[10px] leading-none">{t('wishlist')}</span>
      {!!watchlist?.length && (
        <span className="absolute -top-0.5 -right-0.5 h-4 w-4 rounded-full bg-rose-500 text-white text-[9px] font-bold flex items-center justify-center">
          {watchlist.length > 9 ? '9+' : watchlist.length}
        </span>
      )}
    </Link>
  )
}

function ShitButton() {
  const t = useTranslations('header')

  return (
    <Link
      href="/shit"
      className="hidden sm:flex flex-col items-center gap-0.5 h-auto py-1 px-2 min-w-[52px] rounded-md text-sm font-medium hover:bg-accent hover:text-accent-foreground transition-colors"
    >
      <Sparkles className="h-5 w-5" />
      <span className="text-[10px] leading-none">{t('sellWithPeshoj')}</span>
    </Link>
  )
}

export function AuthButtons() {
  const { data: user, isLoading } = useUser()
  const logoutMutation = useLogout()
  const router = useRouter()
  const { open: openAuthModal } = useAuthModal()
  const t = useTranslations('header')

  const handleLogout = () => {
    logoutMutation.mutate(undefined, { onSuccess: () => router.push('/') })
  }

  const isAdmin = user?.roles?.includes('admin')
  const backendUrl = process.env.NEXT_PUBLIC_BACKEND_URL || 'http://localhost:8000'

  if (isLoading) {
    return <div className="h-9 w-32 animate-pulse rounded-md bg-muted" />
  }

  return (
    <div className="flex items-center">
      {user ? (
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button
              variant="ghost"
              size="sm"
              className="hidden sm:flex flex-col items-center gap-0.5 h-auto py-1 px-2 min-w-[52px]"
            >
              <User className="h-5 w-5" />
              <span className="text-[10px] leading-none truncate max-w-[52px]">
                {user.name.split(' ')[0]}
              </span>
              <ChevronDown className="h-3 w-3 absolute -bottom-0.5 right-1 opacity-50" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="w-48">
            <DropdownMenuItem asChild>
              <Link href="/profile">{t('profile')}</Link>
            </DropdownMenuItem>
            {isAdmin && (
              <>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                  <a href={`${backendUrl}/admin`} target="_blank" rel="noopener noreferrer">
                    <Settings className="mr-2 h-4 w-4" />
                    {t('adminPanel')}
                  </a>
                </DropdownMenuItem>
              </>
            )}
            <DropdownMenuSeparator />
            <DropdownMenuItem onClick={handleLogout} className="text-destructive">
              <LogOut className="mr-2 h-4 w-4" />
              {t('logout')}
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      ) : (
        <NavIconButton icon={User} label={t('login')} onClick={openAuthModal} />
      )}

      <WishlistButton />
      <ShitButton />
    </div>
  )
}
