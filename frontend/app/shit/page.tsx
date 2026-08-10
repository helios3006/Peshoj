'use client'

import { useState } from 'react'
import { CheckCircle2, Rocket, ShieldCheck, Users } from 'lucide-react'
import { Input } from '@/components/ui/input'
import { Textarea } from '@/components/ui/textarea'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { useCreateStoreRegistration } from '@/lib/hooks/use-store-registration'
import { getErrorMessage } from '@/lib/utils'

const benefits = [
  {
    icon: Users,
    title: 'Mijëra blerës çdo ditë',
    description: 'Produktet e tua shfaqen para klientëve që po kërkojnë pikërisht ato.',
  },
  {
    icon: Rocket,
    title: 'Integrim pa mundim',
    description: 'Ne kujdesemi për integrimin teknik — ti fokusohu te shitjet.',
  },
  {
    icon: ShieldCheck,
    title: 'Pa kosto fillestare',
    description: 'Regjistrimi është falas. Diskutojmë kushtet pasi shohim produktet e tua.',
  },
]

export default function ShitPage() {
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
          <h1 className="text-2xl font-bold mb-2">Faleminderit!</h1>
          <p className="text-muted-foreground">
            Aplikimi yt u dërgua me sukses. Ekipi ynë do të të kontaktojë së shpejti në adresën e emailit që dhe.
          </p>
        </div>
      </div>
    )
  }

  return (
    <div className="container mx-auto px-4 py-12">
      <div className="mx-auto max-w-2xl text-center mb-10">
        <h1 className="text-3xl md:text-4xl font-bold mb-3">Shit produktet e tua në Peshoj</h1>
        <p className="text-muted-foreground text-lg">
          Regjistro dyqanin tënd dhe arrij mijëra blerës që krahasojnë çmime çdo ditë.
        </p>
      </div>

      <div className="grid gap-6 sm:grid-cols-3 max-w-3xl mx-auto mb-12">
        {benefits.map((benefit) => {
          const Icon = benefit.icon
          return (
            <div key={benefit.title} className="text-center">
              <div className="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary/10 mb-3">
                <Icon className="h-6 w-6 text-primary" />
              </div>
              <h3 className="font-semibold mb-1">{benefit.title}</h3>
              <p className="text-sm text-muted-foreground">{benefit.description}</p>
            </div>
          )
        })}
      </div>

      <Card className="max-w-xl mx-auto">
        <CardContent className="p-6">
          <form onSubmit={handleSubmit} className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-1.5">
                <Label htmlFor="store_name">Emri i dyqanit *</Label>
                <Input
                  id="store_name"
                  value={form.store_name}
                  onChange={updateField('store_name')}
                  placeholder="p.sh. TechShop AL"
                  required
                />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="website_url">Faqja e internetit *</Label>
                <Input
                  id="website_url"
                  value={form.website_url}
                  onChange={updateField('website_url')}
                  placeholder="p.sh. techshop.al"
                  required
                />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="contact_name">Emri i kontaktit *</Label>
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
                <Label htmlFor="contact_phone">Telefoni</Label>
                <Input
                  id="contact_phone"
                  type="tel"
                  value={form.contact_phone}
                  onChange={updateField('contact_phone')}
                />
              </div>
              <div className="space-y-1.5">
                <Label htmlFor="category">Kategoria e produkteve</Label>
                <Input
                  id="category"
                  value={form.category}
                  onChange={updateField('category')}
                  placeholder="p.sh. Elektronike"
                />
              </div>
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="message">Mesazh</Label>
              <Textarea
                id="message"
                value={form.message}
                onChange={updateField('message')}
                placeholder="Na trego pak më shumë për dyqanin dhe produktet e tua..."
                rows={4}
              />
            </div>

            {createRegistration.isError && (
              <p className="text-sm text-destructive">
                {getErrorMessage(createRegistration.error, 'Diçka shkoi keq. Provo përsëri.')}
              </p>
            )}

            <Button type="submit" className="w-full" disabled={!isValid || createRegistration.isPending}>
              {createRegistration.isPending ? 'Duke dërguar...' : 'Dërgo aplikimin'}
            </Button>
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
