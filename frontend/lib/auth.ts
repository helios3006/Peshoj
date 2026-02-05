import api from './api'

export interface LoginCredentials {
  email: string
  password: string
  remember?: boolean
}

export interface RegisterCredentials {
  name: string
  email: string
  password: string
  password_confirmation: string
}

export interface User {
  id: number
  name: string
  email: string
  email_verified_at: string | null
  created_at: string
  updated_at: string
}

export interface AuthResponse {
  message: string
  user: User
}

// Initialize CSRF protection
export const getCsrfCookie = async () => {
  await api.get('/sanctum/csrf-cookie')
}

// Register a new user
export const register = async (
  credentials: RegisterCredentials,
): Promise<AuthResponse> => {
  await getCsrfCookie()
  const response = await api.post<AuthResponse>('/register', credentials)
  return response.data
}

// Login user
export const login = async (
  credentials: LoginCredentials,
): Promise<AuthResponse> => {
  await getCsrfCookie()
  const response = await api.post<AuthResponse>('/login', credentials)
  return response.data
}

// Logout user
export const logout = async (): Promise<{ message: string }> => {
  const response = await api.post<{ message: string }>('/logout')
  return response.data
}

// Get authenticated user
export const getUser = async (): Promise<User> => {
  const response = await api.get<User>('/api/user')
  return response.data
}
