import { z } from 'zod'

// Temporary schemas - these will be auto-generated after running npm run generate:api
export const loginSchema = z.object({
  email: z.string().email('Invalid email address'),
  password: z.string().min(8, 'Password must be at least 8 characters'),
  remember: z.boolean().optional().default(false),
})

export const registerSchema = z
  .object({
    name: z.string().min(2, 'Name must be at least 2 characters'),
    email: z.string().email('Invalid email address'),
    password: z.string().min(8, 'Password must be at least 8 characters'),
    password_confirmation: z
      .string()
      .min(8, 'Password must be at least 8 characters'),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: "Passwords don't match",
    path: ['password_confirmation'],
  })

export const updatePhoneSchema = z.object({
  phone: z.string().min(1, 'Phone number is required'),
})

export const updateEmailSchema = z.object({
  email: z.string().email('Invalid email address'),
  current_password: z.string().min(1, 'Password is required'),
})

export const updatePasswordSchema = z
  .object({
    current_password: z.string().min(1, 'Password is required'),
    password: z.string().min(8, 'Password must be at least 8 characters'),
    password_confirmation: z
      .string()
      .min(8, 'Password must be at least 8 characters'),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: "Passwords don't match",
    path: ['password_confirmation'],
  })

export type LoginFormData = z.infer<typeof loginSchema>
export type RegisterFormData = z.infer<typeof registerSchema>
export type UpdatePhoneFormData = z.infer<typeof updatePhoneSchema>
export type UpdateEmailFormData = z.infer<typeof updateEmailSchema>
export type UpdatePasswordFormData = z.infer<typeof updatePasswordSchema>
