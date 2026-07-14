'use client'

import { useEffect } from 'react'
import { useRouter } from 'next/navigation'
import { useUser } from '@/lib/hooks/use-auth'
import { ProfileSidebar } from '@/components/profile/profile-sidebar'

export default function ProfileLayout({ children }: { children: React.ReactNode }) {
  const router = useRouter()
  const { data: user, isLoading } = useUser()

  useEffect(() => {
    if (!isLoading && !user) {
      router.push('/login')
    }
  }, [user, isLoading, router])

  if (isLoading) {
    return (
      <div className="container mx-auto px-4 py-10">
        <div className="flex flex-col sm:flex-row gap-8">
          <div className="w-full sm:w-56 shrink-0 space-y-4">
            <div className="h-16 w-16 rounded-full bg-muted animate-pulse" />
            <div className="h-4 w-24 bg-muted animate-pulse rounded" />
          </div>
          <div className="flex-1 h-64 bg-muted animate-pulse rounded-2xl" />
        </div>
      </div>
    )
  }

  if (!user) return null

  return (
    <div className="container mx-auto px-4 py-10">
      <div className="flex flex-col sm:flex-row gap-8">
        <ProfileSidebar />
        <div className="flex-1 min-w-0">{children}</div>
      </div>
    </div>
  )
}
