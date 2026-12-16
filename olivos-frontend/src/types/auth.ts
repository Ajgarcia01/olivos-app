export interface AuthUser {
  id:    number
  name:  string
  email: string
  hora_recordatorios: string
}

export interface LoginForm {
  email:    string
  password: string
  remember: boolean
}
