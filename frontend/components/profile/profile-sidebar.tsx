'use client'

import Link from 'next/link'
import { usePathname, useRouter } from 'next/navigation'
import { Heart, Settings, LogOut } from 'lucide-react'
import { cn } from '@/lib/utils'
import { useUser, useLogout } from '@/lib/hooks/use-auth'

const primaryNavItems = [{ href: '/profile', label: 'My lists', icon: Heart }]
const secondaryNavItems = [{ href: '/profile/settings', label: 'Settings', icon: Settings }]

export function ProfileSidebar() {
  const pathname = usePathname()
  const router = useRouter()
  const { data: user } = useUser()
  const logoutMutation = useLogout()

  const handleLogout = () => {
    logoutMutation.mutate(undefined, { onSuccess: () => router.push('/') })
  }

  if (!user) return null

  const initial = user.name.charAt(0).toUpperCase()

  return (
    <div className="w-full sm:w-56 shrink-0">
      <div className="flex flex-col items-center sm:items-start gap-3 pb-6">
        <div className="h-16 w-16 rounded-full bg-rose-100 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center text-2xl font-bold">
          {initial}
        </div>
        <p className="text-lg font-bold text-foreground text-center sm:text-left">
          {user.name}
        </p>
      </div>

      <div className="border-t border-border" />

      <nav className="flex flex-col gap-1 py-4">
        {primaryNavItems.map((item) => {
          const isActive = pathname === item.href
          return (
            <Link
              key={item.href}
              href={item.href}
              className={cn(
                'flex items-center gap-3 px-2 py-2 rounded-md text-sm transition-colors',
                isActive
                  ? 'font-semibold text-foreground'
                  : 'text-muted-foreground hover:text-foreground'
              )}
            >
              <item.icon className="h-4 w-4" />
              {item.label}
            </Link>
          )
        })}
      </nav>

      <nav className="flex flex-col gap-1">
        {secondaryNavItems.map((item) => {
          const isActive = pathname === item.href
          return (
            <Link
              key={item.href}
              href={item.href}
              className={cn(
                'flex items-center gap-3 px-2 py-2 rounded-md text-sm transition-colors',
                isActive
                  ? 'font-semibold text-foreground'
                  : 'text-muted-foreground hover:text-foreground'
              )}
            >
              <item.icon className="h-4 w-4" />
              {item.label}
            </Link>
          )
        })}
        <button
          onClick={handleLogout}
          className="flex items-center gap-3 px-2 py-2 rounded-md text-sm text-muted-foreground hover:text-foreground transition-colors text-left"
        >
          <LogOut className="h-4 w-4" />
          Log out
        </button>
      </nav>
    </div>
  )
}
