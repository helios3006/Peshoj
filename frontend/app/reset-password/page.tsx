'use client'

import { useState } from 'react'
import Link from 'next/link'
import { useSearchParams } from 'next/navigation'
import { CheckCircle2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useResetPassword } from '@/lib/hooks/use-auth'

export default function ResetPasswordPage() {
  const searchParams = useSearchParams()
  const token = searchParams.get('token') || ''
  const email = searchParams.get('email') || ''

  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const resetMutation = useResetPassword()

  const missingLink = !token || !email

  const onSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    if (!password || password !== passwordConfirmation) return
    resetMutation.mutate({
      token,
      email,
      password,
      password_confirmation: passwordConfirmation,
    })
  }

  return (
    <div className="min-h-[70vh] flex items-center justify-center px-4 py-12">
      <div className="w-full max-w-sm space-y-6">
        <div className="text-center">
          <h1 className="text-2xl font-bold">Rivendos fjalëkalimin</h1>
        </div>

        {missingLink ? (
          <p className="text-center text-sm text-muted-foreground">
            Ky link për rivendosjen e fjalëkalimit është i pavlefshëm. Kërkoni një link të ri
            nga faqja e kyçjes.
          </p>
        ) : resetMutation.isSuccess ? (
          <div className="flex flex-col items-center gap-3 text-center">
            <CheckCircle2 className="h-10 w-10 text-emerald-500" />
            <p className="text-sm text-muted-foreground">
              Fjalëkalimi u rivendos me sukses. Tani mund të kyçeni me fjalëkalimin e ri.
            </p>
            <Link href="/" className="text-sm font-medium text-primary hover:underline">
              Shko te faqja kryesore
            </Link>
          </div>
        ) : (
          <form onSubmit={onSubmit} className="space-y-4">
            {resetMutation.isError && (
              <p className="text-sm text-destructive">
                {(resetMutation.error as { response?: { data?: { message?: string } } })
                  ?.response?.data?.message ||
                  'Ky link është i pavlefshëm ose ka skaduar.'}
              </p>
            )}

            <div className="space-y-1.5">
              <Label htmlFor="reset-password">Fjalëkalimi i ri</Label>
              <Input
                id="reset-password"
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
                minLength={8}
              />
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="reset-password-confirmation">Konfirmo fjalëkalimin</Label>
              <Input
                id="reset-password-confirmation"
                type="password"
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
                required
                minLength={8}
              />
              {passwordConfirmation && password !== passwordConfirmation && (
                <p className="text-xs text-destructive">Fjalëkalimet nuk përputhen</p>
              )}
            </div>

            <Button type="submit" className="w-full" disabled={resetMutation.isPending}>
              {resetMutation.isPending ? 'Duke rivendosur...' : 'Rivendos fjalëkalimin'}
            </Button>
          </form>
        )}
      </div>
    </div>
  )
}
