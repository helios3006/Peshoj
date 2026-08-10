import { Search, ArrowRightLeft, Bell } from 'lucide-react'

const steps = [
  {
    icon: Search,
    title: 'Kërko produktin',
    description:
      'Vendos produktin që kërkon në shiritin e kërkimit dhe shfleto mes mijëra opsioneve.',
    step: '01',
  },
  {
    icon: ArrowRightLeft,
    title: 'Krahaso cmimet',
    description:
      'Shiko çmimet nga dyqane të ndryshme krah për krah dhe gjej ofertën më të mirë menjëherë.',
    step: '02',
  },
  {
    icon: Bell,
    title: 'Njoftohu për uljet',
    description:
      'Merr njoftim kur çmimet ulen. Mos humb asnjë ofertë për produktet që dëshiron.',
    step: '03',
  },
]

export function HowItWorksSection() {
  return (
    <section className="py-10 md:py-14 bg-muted/30">
      <div className="container mx-auto px-4">
        <div className="text-center mb-12">
          <h2 className="text-3xl md:text-4xl font-bold mb-4">Si Funksionon</h2>
          <p className="text-muted-foreground text-lg max-w-2xl mx-auto">
            Gjetja e çmimit më të mirë nuk ka qenë kurrë kaq e lehtë. Thjesht tre hapa të thjeshtë.
          </p>
        </div>

        <div className="grid md:grid-cols-3 gap-8 max-w-5xl mx-auto">
          {steps.map((step, index) => {
            const Icon = step.icon
            return (
              <div key={step.title} className="relative">
                {/* Connector line */}
                {index < steps.length - 1 && (
                  <div className="hidden md:block absolute top-12 left-1/2 w-full h-0.5 bg-gradient-to-r from-primary/50 to-primary/20" />
                )}

                <div className="relative bg-background rounded-2xl p-8 text-center shadow-sm border">
                  {/* Step number */}
                  <span className="absolute -top-4 left-1/2 -translate-x-1/2 bg-primary text-primary-foreground text-sm font-bold px-3 py-1 rounded-full">
                    {step.step}
                  </span>

                  <div className="inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-primary/10 mb-6">
                    <Icon className="h-8 w-8 text-primary" />
                  </div>

                  <h3 className="text-xl font-semibold mb-3">{step.title}</h3>
                  <p className="text-muted-foreground">{step.description}</p>
                </div>
              </div>
            )
          })}
        </div>
      </div>
    </section>
  )
}
