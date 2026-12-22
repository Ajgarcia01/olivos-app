export interface AuthUser {
  id:    number
  name:  string
  email: string
  hora_recordatorios: string
  avisos_correo:      boolean
  correo_dias_antes:  number
}

export interface PreferenciasAviso {
  hora_recordatorios?: string
  avisos_correo?:      boolean
  correo_dias_antes?:  number
}

export interface LoginForm {
  email:    string
  password: string
  remember: boolean
}
