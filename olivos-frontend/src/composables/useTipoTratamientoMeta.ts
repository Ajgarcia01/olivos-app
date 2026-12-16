export interface TipoTratamientoMeta {
  label: string
  color: string
  icon: string
}

// ── Los 4 tipos originales: mismos colores/iconos que ya tenía la app ────────
const FIJOS: Record<string, { color: string; icon: string }> = {
  fitosanitario: {
    color: '#2563eb',
    icon: 'M9.75 3.104v5.714a2.25 2.25 0 0 1-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 0 1 4.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M5 14.5l1.5-4.5m13.3.8 1.4 1.4c1 1-.26 2.24-1.64 1.87l-1.39-.35M5 14.5l-1.39.35c-1.38.37-2.64-.87-1.64-1.87l1.4-1.4',
  },
  fertilizante: {
    color: '#d97706',
    icon: 'M12 21v-7.5M12 13.5c0-3.5-2.5-6-6.5-6.5.2 4 2.7 6.5 6.5 6.5zM12 13.5c0-4.2 2.8-7.3 7-7.8-.3 4.5-3.1 7.8-7 7.8z',
  },
  poda: {
    color: '#7c3aed',
    icon: 'M8.2 6A2.2 2.2 0 1 1 3.8 6 2.2 2.2 0 1 1 8.2 6M8.2 18A2.2 2.2 0 1 1 3.8 18 2.2 2.2 0 1 1 8.2 18M8.5 7.3L19 17.5M8.5 16.7L19 6.5',
  },
  riego: {
    color: '#0284c7',
    icon: 'M12 3.5c2.5 3 5.5 6.8 5.5 10a5.5 5.5 0 1 1-11 0c0-3.2 3-7 5.5-10z',
  },
}

// Icono genérico para tipos personalizados (una hoja)
const ICONO_GENERICO = 'M12 21.5c-4-2-8-6-8-11a8 8 0 0 1 16 0c0 5-4 9-8 11zM8 10.5c1.5 3 4.5 4.5 8 4.5'

// Paleta corta para tipos personalizados — se asigna por hash del nombre
const PALETA_CUSTOM = ['#059669', '#db2777', '#ea580c', '#0d9488', '#4f46e5', '#65a30d']

function hash(nombre: string): number {
  let h = 0
  for (let i = 0; i < nombre.length; i++) {
    h = (h * 31 + nombre.charCodeAt(i)) | 0
  }
  return Math.abs(h)
}

/** Convierte un color hex (#rrggbb) a rgba con la opacidad indicada. */
export function hexToRgba(hex: string, alpha: number): string {
  const clean = hex.replace('#', '')
  const r = parseInt(clean.substring(0, 2), 16)
  const g = parseInt(clean.substring(2, 4), 16)
  const b = parseInt(clean.substring(4, 6), 16)
  return `rgba(${r}, ${g}, ${b}, ${alpha})`
}

export function esTipoFijo(nombre: string): boolean {
  return nombre in FIJOS
}

export function useTipoTratamientoMeta() {
  function meta(nombre: string | null | undefined): TipoTratamientoMeta {
    if (!nombre) {
      return { label: '', color: '#94a3b8', icon: ICONO_GENERICO }
    }
    const fijo = FIJOS[nombre]
    return {
      label: nombre.charAt(0).toUpperCase() + nombre.slice(1),
      color: fijo?.color ?? PALETA_CUSTOM[hash(nombre) % PALETA_CUSTOM.length]!,
      icon:  fijo?.icon ?? ICONO_GENERICO,
    }
  }

  return { meta }
}
