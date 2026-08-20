'use client'

import { useState } from 'react'
import { useTranslations } from 'next-intl'
import { CheckCircle2, Rocket, ShieldCheck, Users } from 'lucide-react'
import { Input } from '@/components/ui/input'
import { Textarea } from '@/components/ui/textarea'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { useCreateStoreRegistration } from '@/lib/hooks/use-store-registration'
import { getErrorMessage } from '@/lib/utils'

const benefits = [
  { key: 'reach', icon: Users },
  { key: 'integration', icon: Rocket },
  { key: 'noCost', icon: ShieldCheck },
] as const

export default function ShitPage() {
  const t = useTranslations('sell')
  const createRegistration = useCreateStoreRegistration()

  const [form, setForm] = useState({
    store_name: '',
    website_url: '',
    contact_name: '',
    contact_email: '',
    contact_phone: '',
    category: '',
    message: '',
  })

  const updateField = (field: keyof typeof form) => (
    e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
  ) => setForm((prev) => ({ ...prev, [field]: e.target.value }))

  const isValid =
    form.store_name.trim() !== '' &&
    form.website_url.trim() !== '' &&
    form.contact_name.trim() !== '' &&
    form.contact_email.trim() !== ''

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    if (!isValid || createRegistration.isPending) return

    createRegistration.mutate({
      store_name: form.store_name,
      website_url: form.website_url,
      contact_name: form.contact_name,
      contact_email: form.contact_email,
      contact_phone: form.contact_phone || undefined,
      category: form.category || undefined,
      message: form.message || undefined,
    })
  }

  if (createRegistration.isSuccess) {
    return (
      <div className="container mx-auto px-4 py-16">
        <div className="mx-auto flex max-w-md flex-col items-center text-center">
          <CheckCircle2 className="h-16 w-16 text-primary mb-4" />
          <h1 className="text-2xl font-bold mb-2">{t('thankYou')}</h1>
          <p className="text-muted-foreground">{t('submittedBody')}</p>
        </div>
      </div>
    )
  }

  return (
    <div className="container mx-auto px-4 py-12">
      <div className="mx-auto max-w-2xl text-center mb-10">
        <h1 className="text-3xl md:text-4xl font-bold mb-3">{t('title')}</h1>
        <p className="text-muted-foreground text-lg">{t('subtitle')}</p>
      </div>

      <div className="grid gap-6 sm:grid-cols-3 max-w-3xl mx-auto mb-12">
        {benefits.map((benefit) => {
          const Icon = benefit.icon
          return (
            <div key={benefit.key} className="text-center">
              <div className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary/10 mb-3">
                <Icon className="h-6 w-6 text-primary" />
              </div>
              <h3 className="font-semibold mb-1">
                {t(`benefits.${benefit.key}.title`)}
              </h3>
              <p className="text-sm text-muted-foreground">
                {t(`benefits.${benefit.key}.description`)}
              </p>
            </div>
          )
        })}
      </div>

      <Card className="max-w-xl mx-auto">
        <CardContent className="p-6">
          <form onSubmit={handleSubmit} className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-1.5">
                <Label htmlFor="store_name">{t('form.storeName')} *</Label>
                <Input
                  id="store_name"
                  value={form.store_name}
                  onChange={updateField('store_name')}
                  placeholder={t('form.storeNamePlaceholder')}
                  required
                />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="website_url">{t('form.website')} *</Label>
                <Input
                  id="website_url"
                  value={form.website_url}
                  onChange={updateField('website_url')}
                  placeholder={t('form.websitePlaceholder')}
                  required
                />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="contact_name">{t('form.contactName')} *</Label>
                <Input
                  id="contact_name"
                  value={form.contact_name}
                  onChange={updateField('contact_name')}
                  required
                />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="contact_email">Email *</Label>
                <Input
                  id="contact_email"
                  type="email"
                  value={form.contact_email}
                  onChange={updateField('contact_email')}
                  required
                />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="contact_phone">{t('form.phone')}</Label>
                <Input
                  id="contact_phone"
                  type="tel"
                  value={form.contact_phone}
                  onChange={updateField('contact_phone')}
                />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="category">{t('form.category')}</Label>
                <Input
                  id="category"
                  value={form.category}
                  onChange={updateField('category')}
                  placeholder={t('form.categoryPlaceholder')}
                />
              </div>
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="message">{t('form.message')}</Label>
              <Textarea
                id="message"
                value={form.message}
                onChange={updateField('message')}
                placeholder={t('form.messagePlaceholder')}
                rows={4}
              />
            </div>

            {createRegistration.isError && (
              <p className="text-sm text-destructive">
                {getErrorMessage(createRegistration.error, t('form.genericError'))}
              </p>
            )}

            <Button type="submit" className="w-full" disabled={!isValid || createRegistration.isPending}>
              {createRegistration.isPending ? t('form.sending') : t('form.submit')}
            </Button>
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
