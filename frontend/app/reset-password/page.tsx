'use client'

import { useState } from 'react'
import Link from 'next/link'
import { useSearchParams } from 'next/navigation'
import { useTranslations } from 'next-intl'
import { CheckCircle2 } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useResetPassword } from '@/lib/hooks/use-auth'

export default function ResetPasswordPage() {
  const t = useTranslations('auth.reset')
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
          <h1 className="text-2xl font-bold">{t('title')}</h1>
        </div>

        {missingLink ? (
          <p className="text-center text-sm text-muted-foreground">{t('invalidLink')}</p>
        ) : resetMutation.isSuccess ? (
          <div className="flex flex-col items-center gap-3 text-center">
            <CheckCircle2 className="h-10 w-10 text-emerald-500" />
            <p className="text-sm text-muted-foreground">{t('success')}</p>
            <Link href="/" className="text-sm font-medium text-primary hover:underline">
              {t('goHome')}
            </Link>
          </div>
        ) : (
          <form onSubmit={onSubmit} className="space-y-4">
            {resetMutation.isError && (
              <p className="text-sm text-destructive">
                {(resetMutation.error as { response?: { data?: { message?: string } } })
                  ?.response?.data?.message ||
                  t('expiredLink')}
              </p>
            )}

            <div className="space-y-1.5">
              <Label htmlFor="reset-password">{t('newPassword')}</Label>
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
              <Label htmlFor="reset-password-confirmation">{t('confirmPassword')}</Label>
              <Input
                id="reset-password-confirmation"
                type="password"
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
                required
                minLength={8}
              />
              {passwordConfirmation && password !== passwordConfirmation && (
                <p className="text-xs text-destructive">{t('mismatch')}</p>
              )}
            </div>

            <Button type="submit" className="w-full" disabled={resetMutation.isPending}>
              {resetMutation.isPending ? t('resetting') : t('title')}
            </Button>
          </form>
        )}
      </div>
    </div>
  )
}
