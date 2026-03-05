'use client'

import Link from 'next/link'
import { User, ChevronDown, LogOut, Settings } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { useUser, useLogout } from '@/lib/hooks/use-auth'
import { useRouter } from 'next/navigation'

export function AuthButtons() {
  const { data: user, isLoading } = useUser()
  const logoutMutation = useLogout()
  const router = useRouter()

  const handleLogout = () => {
    logoutMutation.mutate(undefined, {
      onSuccess: () => router.push('/'),
    })
  }

  const isAdmin = user?.roles?.includes('admin')
  const backendUrl =
    process.env.NEXT_PUBLIC_BACKEND_URL || 'http://localhost:8000'

  if (isLoading) {
    return <div className="h-9 w-20 animate-pulse rounded-md bg-muted" />
  }

  if (user) {
    return (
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
          {isAdmin && (
            <>
              <DropdownMenuSeparator />
              <DropdownMenuItem asChild>
                <a
                  href={`${backendUrl}/admin`}
                  target="_blank"
                  rel="noopener noreferrer"
                >
                  <Settings className="mr-2 h-4 w-4" />
                  Admin Panel
                </a>
              </DropdownMenuItem>
            </>
          )}
          <DropdownMenuSeparator />
          <DropdownMenuItem onClick={handleLogout} className="text-destructive">
            <LogOut className="mr-2 h-4 w-4" />
            Logout
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    )
  }

  return (
    <>
      <Button variant="ghost" asChild className="hidden sm:inline-flex">
        <Link href="/login">Log in</Link>
      </Button>
      <Button asChild>
        <Link href="/register">Sign up</Link>
      </Button>
    </>
  )
}
