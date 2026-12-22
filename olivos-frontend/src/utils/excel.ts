// Generador mínimo de .xlsx (un ZIP con XML sin comprimir), para no añadir
// una dependencia solo para exportar dos tablas.

export type Celda = string | number | Date | null
export interface Hoja {
  nombre: string
  columnas: string[]
  filas: Celda[][]
}

const escapar = (t: string) => t
  // eslint-disable-next-line no-control-regex
  .replace(/[\u0000-\u0008\u000b\u000c\u000e-\u001f]/g, '')
  .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')

const letra = (i: number): string =>
  (i >= 26 ? letra(Math.floor(i / 26) - 1) : '') + String.fromCharCode(65 + (i % 26))

// Excel cuenta los días desde el 30/12/1899
const serie = (d: Date) => (Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()) - Date.UTC(1899, 11, 30)) / 86_400_000

function celda(valor: Celda, ref: string, cabecera: boolean): string {
  if (valor === null || valor === '') return ''
  if (valor instanceof Date) return `<c r="${ref}" s="2"><v>${serie(valor)}</v></c>`
  if (typeof valor === 'number') return `<c r="${ref}"><v>${valor}</v></c>`
  return `<c r="${ref}" t="inlineStr"${cabecera ? ' s="1"' : ''}><is><t xml:space="preserve">${escapar(valor)}</t></is></c>`
}

function hojaXml({ columnas, filas }: Hoja): string {
  const xml = [columnas, ...filas].map((fila, f) =>
    `<row r="${f + 1}">${fila.map((v, c) => celda(v, `${letra(c)}${f + 1}`, f === 0)).join('')}</row>`)
  const fin = `${letra(columnas.length - 1)}${filas.length + 1}`

  return `<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">`
    + `<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" state="frozen"/></sheetView></sheetViews>`
    + `<cols><col min="1" max="${columnas.length}" width="18" customWidth="1"/></cols>`
    + `<sheetData>${xml.join('')}</sheetData><autoFilter ref="A1:${fin}"/></worksheet>`
}

const TABLA_CRC = Array.from({ length: 256 }, (_, n) => {
  let c = n
  for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1
  return c >>> 0
})

function crc32(datos: Uint8Array): number {
  let c = 0xffffffff
  for (const byte of datos) c = TABLA_CRC[(c ^ byte) & 0xff]! ^ (c >>> 8)
  return (c ^ 0xffffffff) >>> 0
}

function zip(archivos: [string, string][]): Uint8Array<ArrayBuffer> {
  const codificar = new TextEncoder()
  const partes: Uint8Array[] = []
  const indice: Uint8Array[] = []
  let posicion = 0

  const cabecera = (tam: number, escribir: (v: DataView) => void) => {
    const b = new Uint8Array(tam)
    escribir(new DataView(b.buffer))
    return b
  }

  for (const [nombre, contenido] of archivos) {
    const n = codificar.encode(nombre)
    const d = codificar.encode(contenido)
    const crc = crc32(d)

    const local = cabecera(30, v => {
      v.setUint32(0, 0x04034b50, true); v.setUint16(4, 20, true); v.setUint16(6, 0x0800, true)
      v.setUint16(12, 0x21, true); v.setUint32(14, crc, true)
      v.setUint32(18, d.length, true); v.setUint32(22, d.length, true); v.setUint16(26, n.length, true)
    })
    const entrada = cabecera(46, v => {
      v.setUint32(0, 0x02014b50, true); v.setUint16(4, 20, true); v.setUint16(6, 20, true)
      v.setUint16(8, 0x0800, true); v.setUint16(14, 0x21, true); v.setUint32(16, crc, true)
      v.setUint32(20, d.length, true); v.setUint32(24, d.length, true); v.setUint16(28, n.length, true)
      v.setUint32(42, posicion, true)
    })

    partes.push(local, n, d)
    indice.push(entrada, n)
    posicion += local.length + n.length + d.length
  }

  const tamIndice = indice.reduce((s, p) => s + p.length, 0)
  const final = cabecera(22, v => {
    v.setUint32(0, 0x06054b50, true); v.setUint16(8, archivos.length, true)
    v.setUint16(10, archivos.length, true); v.setUint32(12, tamIndice, true); v.setUint32(16, posicion, true)
  })

  const todo = [...partes, ...indice, final]
  const salida = new Uint8Array(todo.reduce((s, p) => s + p.length, 0))
  let i = 0
  for (const p of todo) { salida.set(p, i); i += p.length }
  return salida
}

export function crearExcel(hojas: Hoja[]): Uint8Array<ArrayBuffer> {
  const ns = 'http://schemas.openxmlformats.org'
  const tipo = 'application/vnd.openxmlformats-officedocument.spreadsheetml'

  return zip([
    ['[Content_Types].xml',
      `<Types xmlns="${ns}/package/2006/content-types">`
      + `<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>`
      + `<Default Extension="xml" ContentType="application/xml"/>`
      + `<Override PartName="/xl/workbook.xml" ContentType="${tipo}.sheet.main+xml"/>`
      + `<Override PartName="/xl/styles.xml" ContentType="${tipo}.styles+xml"/>`
      + hojas.map((_, i) => `<Override PartName="/xl/worksheets/sheet${i + 1}.xml" ContentType="${tipo}.worksheet+xml"/>`).join('')
      + `</Types>`],
    ['_rels/.rels',
      `<Relationships xmlns="${ns}/package/2006/relationships">`
      + `<Relationship Id="rId1" Type="${ns}/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>`
      + `</Relationships>`],
    ['xl/workbook.xml',
      `<workbook xmlns="${ns}/spreadsheetml/2006/main" xmlns:r="${ns}/officeDocument/2006/relationships"><sheets>`
      + hojas.map((h, i) => `<sheet name="${escapar(h.nombre)}" sheetId="${i + 1}" r:id="rId${i + 1}"/>`).join('')
      + `</sheets></workbook>`],
    ['xl/_rels/workbook.xml.rels',
      `<Relationships xmlns="${ns}/package/2006/relationships">`
      + hojas.map((_, i) => `<Relationship Id="rId${i + 1}" Type="${ns}/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet${i + 1}.xml"/>`).join('')
      + `<Relationship Id="rId${hojas.length + 1}" Type="${ns}/officeDocument/2006/relationships/styles" Target="styles.xml"/>`
      + `</Relationships>`],
    ['xl/styles.xml',
      `<styleSheet xmlns="${ns}/spreadsheetml/2006/main">`
      + `<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>`
      + `<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>`
      + `<borders count="1"><border/></borders>`
      + `<cellStyleXfs count="1"><xf/></cellStyleXfs>`
      + `<cellXfs count="3"><xf/><xf fontId="1" applyFont="1"/><xf numFmtId="14" applyNumberFormat="1"/></cellXfs>`
      + `</styleSheet>`],
    ...hojas.map((h, i): [string, string] => [`xl/worksheets/sheet${i + 1}.xml`, hojaXml(h)]),
  ])
}

export function descargarExcel(nombreArchivo: string, hojas: Hoja[]): void {
  const blob = new Blob([crearExcel(hojas)], {
    type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  })
  const url = URL.createObjectURL(blob)
  const enlace = document.createElement('a')
  enlace.href = url
  enlace.download = nombreArchivo
  enlace.click()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
