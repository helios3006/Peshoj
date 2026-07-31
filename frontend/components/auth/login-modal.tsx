'use client'

import { useState } from 'react'
import { usePathname } from 'next/navigation'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Separator } from '@/components/ui/separator'
import { loginSchema, registerSchema } from '@/lib/schemas/auth-schemas'
import { useLogin, useRegister, useForgotPassword } from '@/lib/hooks/use-auth'
import { LoginRequest, RegisterRequest } from '@/src/api/generated'

type View = 'choice' | 'email-login' | 'email-register' | 'forgot-password'

function GoogleIcon() {
  return (
    <svg viewBox="0 0 24 24" className="h-4 w-4" aria-hidden="true">
      <path
        fill="#4285F4"
        d="M23.52 12.27c0-.85-.08-1.67-.22-2.45H12v4.64h6.47c-.28 1.5-1.13 2.77-2.4 3.62v3.01h3.88c2.27-2.09 3.57-5.17 3.57-8.82Z"
      />
      <path
        fill="#34A853"
        d="M12 24c3.24 0 5.96-1.07 7.95-2.91l-3.88-3.01c-1.08.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.96H1.27v3.11C3.25 21.3 7.31 24 12 24Z"
      />
      <path
        fill="#FBBC05"
        d="M5.27 14.27a7.2 7.2 0 0 1 0-4.54V6.62H1.27a12 12 0 0 0 0 10.76l4-3.11Z"
      />
      <path
        fill="#EA4335"
        d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0 7.31 0 3.25 2.7 1.27 6.62l4 3.11C6.22 6.86 8.87 4.75 12 4.75Z"
      />
    </svg>
  )
}

export function LoginModal({
  open,
  onOpenChange,
}: {
  open: boolean
  onOpenChange: (open: boolean) => void
}) {
  const [view, setView] = useState<View>('choice')
  const pathname = usePathname()
  const backendUrl = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8004'
  const googleHref = `${backendUrl}/auth/google/redirect?redirect_uri=${encodeURIComponent(pathname || '/')}`

  const loginMutation = useLogin()
  const registerMutation = useRegister()
  const forgotPasswordMutation = useForgotPassword()
  const [forgotEmail, setForgotEmail] = useState('')

  const loginForm = useForm<LoginRequest>({
    resolver: zodResolver(loginSchema),
    defaultValues: { email: '', password: '', remember: false },
  })

  const registerForm = useForm<RegisterRequest>({
    resolver: zodResolver(registerSchema),
    defaultValues: { name: '', email: '', password: '', password_confirmation: '' },
  })

  const close = () => {
    onOpenChange(false)
    setView('choice')
    loginForm.reset()
    registerForm.reset()
    setForgotEmail('')
    forgotPasswordMutation.reset()
  }

  const onLogin = loginForm.handleSubmit((data) => {
    loginMutation.mutate(data, { onSuccess: close })
  })

  const onRegister = registerForm.handleSubmit((data) => {
    registerMutation.mutate(data, { onSuccess: close })
  })

  const onForgotPassword = (e: React.FormEvent) => {
    e.preventDefault()
    if (!forgotEmail) return
    forgotPasswordMutation.mutate({ email: forgotEmail })
  }

  return (
    <Dialog open={open} onOpenChange={(next) => (next ? onOpenChange(next) : close())}>
      <DialogContent className="sm:max-w-sm">
        {view === 'choice' && (
          <>
            <DialogHeader>
              <DialogTitle className="text-center">Mirë se vini!</DialogTitle>
              <DialogDescription className="text-center">
                Kyçuni për të ndjekur alarmet dhe produktet tuaja të preferuara.
              </DialogDescription>
            </DialogHeader>

            <div className="space-y-3">
              <a
                href={googleHref}
                className="flex w-full items-center justify-center gap-2 rounded-md border border-input bg-background px-4 py-2 text-sm font-medium shadow-sm hover:bg-accent transition-colors"
              >
                <GoogleIcon />
                Vazhdo me Google
              </a>

              <div className="relative py-1">
                <Separator />
                <span className="absolute inset-0 -top-2.5 flex items-center justify-center">
                  <span className="bg-background px-2 text-xs text-muted-foreground">ose</span>
                </span>
              </div>

              <Button
                variant="secondary"
                className="w-full"
                onClick={() => setView('email-login')}
              >
                Vazhdo me email
              </Button>
            </div>
          </>
        )}

        {view === 'email-login' && (
          <>
            <DialogHeader>
              <DialogTitle>Kyçu</DialogTitle>
            </DialogHeader>

            {loginMutation.error && (
              <p className="text-sm text-destructive">
                Kredencialet e dhëna janë të pasakta.
              </p>
            )}

            <form onSubmit={onLogin} className="space-y-4">
              <div className="space-y-1.5">
                <Label htmlFor="modal-email">Email</Label>
                <Input id="modal-email" type="email" {...loginForm.register('email')} />
                {loginForm.formState.errors.email && (
                  <p className="text-xs text-destructive">
                    {loginForm.formState.errors.email.message}
                  </p>
                )}
              </div>

              <div className="space-y-1.5">
                <div className="flex items-center justify-between">
                  <Label htmlFor="modal-password">Fjalëkalimi</Label>
                  <button
                    type="button"
                    className="text-xs font-medium text-primary hover:underline"
                    onClick={() => setView('forgot-password')}
                  >
                    Keni harruar fjalëkalimin?
                  </button>
                </div>
                <Input
                  id="modal-password"
                  type="password"
                  {...loginForm.register('password')}
                />
                {loginForm.formState.errors.password && (
                  <p className="text-xs text-destructive">
                    {loginForm.formState.errors.password.message}
                  </p>
                )}
              </div>

              <Button type="submit" className="w-full" disabled={loginMutation.isPending}>
                {loginMutation.isPending ? 'Duke u kyçur...' : 'Kyçu'}
              </Button>
            </form>

            <p className="text-center text-sm text-muted-foreground">
              Nuk keni llogari?{' '}
              <button
                type="button"
                className="font-medium text-primary hover:underline"
                onClick={() => setView('email-register')}
              >
                Regjistrohu
              </button>
            </p>
          </>
        )}

        {view === 'forgot-password' && (
          <>
            <DialogHeader>
              <DialogTitle>Rivendos fjalëkalimin</DialogTitle>
              <DialogDescription>
                Vendosni email-in tuaj dhe do t&apos;ju dërgojmë një link për rivendosjen e
                fjalëkalimit.
              </DialogDescription>
            </DialogHeader>

            {forgotPasswordMutation.isSuccess ? (
              <p className="text-sm text-muted-foreground">
                Nëse ky email ekziston, ju kemi dërguar një link për rivendosjen e
                fjalëkalimit.
              </p>
            ) : (
              <form onSubmit={onForgotPassword} className="space-y-4">
                <div className="space-y-1.5">
                  <Label htmlFor="modal-forgot-email">Email</Label>
                  <Input
                    id="modal-forgot-email"
                    type="email"
                    required
                    value={forgotEmail}
                    onChange={(e) => setForgotEmail(e.target.value)}
                  />
                  {forgotPasswordMutation.isError && (
                    <p className="text-xs text-destructive">
                      Nuk u gjet asnjë llogari me këtë email.
                    </p>
                  )}
                </div>

                <Button
                  type="submit"
                  className="w-full"
                  disabled={forgotPasswordMutation.isPending}
                >
                  {forgotPasswordMutation.isPending ? 'Duke dërguar...' : 'Dërgo link-un'}
                </Button>
              </form>
            )}

            <p className="text-center text-sm text-muted-foreground">
              <button
                type="button"
                className="font-medium text-primary hover:underline"
                onClick={() => setView('email-login')}
              >
                Kthehu te kyçja
              </button>
            </p>
          </>
        )}

        {view === 'email-register' && (
          <>
            <DialogHeader>
              <DialogTitle>Regjistrohu</DialogTitle>
            </DialogHeader>

            {registerMutation.error && (
              <p className="text-sm text-destructive">
                Regjistrimi dështoi. Provoni përsëri.
              </p>
            )}

            <form onSubmit={onRegister} className="space-y-4">
              <div className="space-y-1.5">
                <Label htmlFor="modal-name">Emri</Label>
                <Input id="modal-name" type="text" {...registerForm.register('name')} />
                {registerForm.formState.errors.name && (
                  <p className="text-xs text-destructive">
                    {registerForm.formState.errors.name.message}
                  </p>
                )}
              </div>

              <div className="space-y-1.5">
                <Label htmlFor="modal-register-email">Email</Label>
                <Input
                  id="modal-register-email"
                  type="email"
                  {...registerForm.register('email')}
                />
                {registerForm.formState.errors.email && (
                  <p className="text-xs text-destructive">
                    {registerForm.formState.errors.email.message}
                  </p>
                )}
              </div>

              <div className="space-y-1.5">
                <Label htmlFor="modal-register-password">Fjalëkalimi</Label>
                <Input
                  id="modal-register-password"
                  type="password"
                  {...registerForm.register('password')}
                />
                {registerForm.formState.errors.password && (
                  <p className="text-xs text-destructive">
                    {registerForm.formState.errors.password.message}
                  </p>
                )}
              </div>

              <div className="space-y-1.5">
                <Label htmlFor="modal-password-confirmation">Konfirmo fjalëkalimin</Label>
                <Input
                  id="modal-password-confirmation"
                  type="password"
                  {...registerForm.register('password_confirmation')}
                />
                {registerForm.formState.errors.password_confirmation && (
                  <p className="text-xs text-destructive">
                    {registerForm.formState.errors.password_confirmation.message}
                  </p>
                )}
              </div>

              <Button type="submit" className="w-full" disabled={registerMutation.isPending}>
                {registerMutation.isPending ? 'Duke regjistruar...' : 'Regjistrohu'}
              </Button>
            </form>

            <p className="text-center text-sm text-muted-foreground">
              Keni tashmë llogari?{' '}
              <button
                type="button"
                className="font-medium text-primary hover:underline"
                onClick={() => setView('email-login')}
              >
                Kyçu
              </button>
            </p>
          </>
        )}
      </DialogContent>
    </Dialog>
  )
}
