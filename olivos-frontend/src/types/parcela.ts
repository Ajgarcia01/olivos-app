export interface Parcela {
  id:               number
  nombre:           string
  descripcion:      string | null
  hectareas:        number | null
  fanegas:          number | null
  tipo_tierra:      string | null
  anio_plantacion:  number | null
  latitud:          number | null
  longitud:         number | null
  via:              string | null
  localidad:        string | null
  municipio:        string | null
  provincia:        string | null
  codigo_postal:    string | null
  perimetro:        [number, number][] | null
  created_at:       string
}

export interface ParcelaForm {
  nombre:           string
  descripcion:      string | null
  hectareas:        number | null
  fanegas:          number | null
  tipo_tierra:      string | null
  anio_plantacion:  number | null
  latitud:          number | null
  longitud:         number | null
  via:              string | null
  localidad:        string | null
  municipio:        string | null
  provincia:        string | null
  codigo_postal:    string | null
  perimetro:        [number, number][] | null
}
