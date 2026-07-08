'use client'

import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { ChevronRight, Settings as SettingsIcon } from 'lucide-react'
import {
  updatePhoneSchema,
  updateEmailSchema,
  updatePasswordSchema,
  type UpdatePhoneFormData,
  type UpdateEmailFormData,
  type UpdatePasswordFormData,
} from '@/lib/schemas/auth-schemas'
import { useUser, useUpdatePhone, useUpdateEmail, useUpdatePassword } from '@/lib/hooks/use-auth'
import { getErrorMessage } from '@/lib/utils'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from '@/components/ui/dialog'

function AccountRow({
  label,
  value,
  onClick,
}: {
  label: string
  value: string
  onClick: () => void
}) {
  return (
    <button
      onClick={onClick}
      className="w-full flex items-center justify-between py-4 border-b border-border text-left hover:bg-muted/40 transition-colors px-1 -mx-1"
    >
      <div>
        <p className="text-sm font-semibold text-foreground">{label}</p>
        <p className="text-sm text-muted-foreground">{value || '-'}</p>
      </div>
      <ChevronRight className="h-4 w-4 text-muted-foreground shrink-0" />
    </button>
  )
}

function PhoneDialog({ open, onOpenChange, currentPhone }: { open: boolean; onOpenChange: (v: boolean) => void; currentPhone: string }) {
  const { mutate, isPending, error } = useUpdatePhone()
  const { register, handleSubmit, formState: { errors } } = useForm<UpdatePhoneFormData>({
    resolver: zodResolver(updatePhoneSchema),
    defaultValues: { phone: currentPhone },
  })

  const onSubmit = (data: UpdatePhoneFormData) => {
    mutate(data, { onSuccess: () => onOpenChange(false) })
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Phone number</DialogTitle>
        </DialogHeader>
        <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
          {error && (
            <p className="text-sm text-destructive">
              {getErrorMessage(error, 'Failed to update phone number.')}
            </p>
          )}
          <div className="space-y-1.5">
            <Label htmlFor="phone">Phone number</Label>
            <Input id="phone" type="tel" {...register('phone')} />
            {errors.phone && <p className="text-sm text-destructive">{errors.phone.message}</p>}
          </div>
          <DialogFooter>
            <Button type="submit" disabled={isPending}>
              {isPending ? 'Saving...' : 'Save'}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  )
}

function EmailDialog({ open, onOpenChange, currentEmail }: { open: boolean; onOpenChange: (v: boolean) => void; currentEmail: string }) {
  const { mutate, isPending, error } = useUpdateEmail()
  const { register, handleSubmit, formState: { errors } } = useForm<UpdateEmailFormData>({
    resolver: zodResolver(updateEmailSchema),
    defaultValues: { email: currentEmail, current_password: '' },
  })

  const onSubmit = (data: UpdateEmailFormData) => {
    mutate(data, { onSuccess: () => onOpenChange(false) })
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Change email</DialogTitle>
        </DialogHeader>
        <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
          {error && (
            <p className="text-sm text-destructive">
              {getErrorMessage(error, 'Failed to update email.')}
            </p>
          )}
          <div className="space-y-1.5">
            <Label htmlFor="email">Email address</Label>
            <Input id="email" type="email" {...register('email')} />
            {errors.email && <p className="text-sm text-destructive">{errors.email.message}</p>}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="current_password">Current password</Label>
            <Input id="current_password" type="password" {...register('current_password')} />
            {errors.current_password && (
              <p className="text-sm text-destructive">{errors.current_password.message}</p>
            )}
          </div>
          <DialogFooter>
            <Button type="submit" disabled={isPending}>
              {isPending ? 'Saving...' : 'Save'}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  )
}

function PasswordDialog({ open, onOpenChange }: { open: boolean; onOpenChange: (v: boolean) => void }) {
  const { mutate, isPending, error } = useUpdatePassword()
  const { register, handleSubmit, formState: { errors }, reset } = useForm<UpdatePasswordFormData>({
    resolver: zodResolver(updatePasswordSchema),
    defaultValues: { current_password: '', password: '', password_confirmation: '' },
  })

  const onSubmit = (data: UpdatePasswordFormData) => {
    mutate(data, {
      onSuccess: () => {
        reset()
        onOpenChange(false)
      },
    })
  }

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Change password</DialogTitle>
        </DialogHeader>
        <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
          {error && (
            <p className="text-sm text-destructive">
              {getErrorMessage(error, 'Failed to update password.')}
            </p>
          )}
          <div className="space-y-1.5">
            <Label htmlFor="current_password">Current password</Label>
            <Input id="current_password" type="password" {...register('current_password')} />
            {errors.current_password && (
              <p className="text-sm text-destructive">{errors.current_password.message}</p>
            )}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="password">New password</Label>
            <Input id="password" type="password" {...register('password')} />
            {errors.password && <p className="text-sm text-destructive">{errors.password.message}</p>}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="password_confirmation">Confirm new password</Label>
            <Input id="password_confirmation" type="password" {...register('password_confirmation')} />
            {errors.password_confirmation && (
              <p className="text-sm text-destructive">{errors.password_confirmation.message}</p>
            )}
          </div>
          <DialogFooter>
            <Button type="submit" disabled={isPending}>
              {isPending ? 'Saving...' : 'Save'}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  )
}

export default function SettingsPage() {
  const { data: user } = useUser()
  const [openDialog, setOpenDialog] = useState<'phone' | 'email' | 'password' | null>(null)

  if (!user) return null

  return (
    <div>
      <h1 className="flex items-center gap-2 text-xl font-bold text-foreground mb-6">
        <SettingsIcon className="h-5 w-5" />
        Account
      </h1>

      <div className="bg-muted/30 rounded-2xl px-4">
        <AccountRow
          label="Phone number"
          value={user.phone ?? ''}
          onClick={() => setOpenDialog('phone')}
        />
        <AccountRow label="Change email" value={user.email} onClick={() => setOpenDialog('email')} />
        <AccountRow
          label="Change password"
          value="Update password"
          onClick={() => setOpenDialog('password')}
        />
      </div>

      <PhoneDialog
        open={openDialog === 'phone'}
        onOpenChange={(v) => setOpenDialog(v ? 'phone' : null)}
        currentPhone={user.phone ?? ''}
      />
      <EmailDialog
        open={openDialog === 'email'}
        onOpenChange={(v) => setOpenDialog(v ? 'email' : null)}
        currentEmail={user.email}
      />
      <PasswordDialog
        open={openDialog === 'password'}
        onOpenChange={(v) => setOpenDialog(v ? 'password' : null)}
      />
    </div>
  )
}
