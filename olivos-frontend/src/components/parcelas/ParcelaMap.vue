<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png'
import markerIcon   from 'leaflet/dist/images/marker-icon.png'
import markerShadow from 'leaflet/dist/images/marker-shadow.png'

delete (L.Icon.Default.prototype as any)._getIconUrl
L.Icon.Default.mergeOptions({ iconUrl: markerIcon, iconRetinaUrl: markerIcon2x, shadowUrl: markerShadow })

export interface DireccionInfo {
  via:           string | null
  localidad:     string | null
  municipio:     string | null
  provincia:     string | null
  codigo_postal: string | null
}

interface NominatimResult {
  lat:          string
  lon:          string
  display_name: string
}

const props = withDefaults(defineProps<{
  lat?:       number | null
  lng?:       number | null
  nombre?:    string
  perimetro?: [number, number][] | null
  editable?:  boolean
}>(), { editable: false })

const emit = defineEmits<{
  pick:    [lat: number, lng: number, direccion: DireccionInfo]
  polygon: [coords: [number, number][] | null]
}>()

const POLYGON_STYLE      = { color: '#16a34a', weight: 2, fillColor: '#16a34a', fillOpacity: 0.15 }
// const POLYGON_STYLE_EDIT = { color: '#16a34a', weight: 2, fillColor: '#16a34a', fillOpacity: 0.08, dashArray: '5,5' }

// Centro de España: solo se usa si la parcela aún no tiene coordenadas
const DEFAULT_LAT  = 40.0
const DEFAULT_LNG  = -3.7
const ZOOM_LOCATED = 15
const ZOOM_DEFAULT = 6

const wrapperEl     = ref<HTMLElement | null>(null)
const mapEl         = ref<HTMLElement | null>(null)
const searchQuery   = ref('')
const searchResults = ref<NominatimResult[]>([])
const searching     = ref(false)
const activeLayer   = ref<'mapa' | 'satelite'>('satelite')
const drawing       = ref(false)
const polygonExists = ref(false)
const vertexCount   = ref(0)
const isFullscreen  = ref(false)

let map:             L.Map          | null = null
let marker:          L.Marker       | null = null
let osmLayer:        L.TileLayer    | null = null
let satelliteLayer:  L.TileLayer    | null = null
let labelsLayer:     L.TileLayer    | null = null
let polygonLayer:    L.Polygon      | null = null
let tempPolyline:    L.Polyline     | null = null
let tempCoords:      L.LatLng[]            = []
let tempMarkers:     L.CircleMarker[]      = []

// ── Fullscreen ─────────────────────────────────────────────

function toggleFullscreen() {
  if (!wrapperEl.value) return
  if (!document.fullscreenElement) {
    wrapperEl.value.requestFullscreen()
  } else {
    document.exitFullscreen()
  }
}

function onFullscreenChange() {
  isFullscreen.value = !!document.fullscreenElement
  setTimeout(() => map?.invalidateSize(), 150)
}

// ── Zoom ───────────────────────────────────────────────────

function zoomIn()  { map?.zoomIn() }
function zoomOut() { map?.zoomOut() }

// ── Geocoding ──────────────────────────────────────────────

async function reverseGeocode(lat: number, lng: number): Promise<DireccionInfo> {
  try {
    const res = await fetch(
      `https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`,
      { headers: { 'Accept-Language': 'es' } }
    )
    const data = await res.json()
    const a = data.address ?? {}
    return {
      via:           a.road ?? a.path ?? a.track ?? a.pedestrian ?? null,
      localidad:     a.hamlet ?? a.village ?? a.suburb ?? a.neighbourhood ?? a.town ?? null,
      municipio:     a.municipality ?? a.city ?? a.town ?? a.village ?? null,
      provincia:     a.province ?? a.county ?? a.state ?? null,
      codigo_postal: a.postcode ?? null,
    }
  } catch {
    return { via: null, localidad: null, municipio: null, provincia: null, codigo_postal: null }
  }
}

async function buscar() {
  const q = searchQuery.value.trim()
  if (!q) return
  searching.value = true
  try {
    const res = await fetch(
      `https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(q)}&format=json&limit=5&countrycodes=es`,
      { headers: { 'Accept-Language': 'es' } }
    )
    searchResults.value = await res.json()
  } catch {
    searchResults.value = []
  } finally {
    searching.value = false
  }
}

function irA(result: NominatimResult) {
  if (!map) return
  map.flyTo([parseFloat(result.lat), parseFloat(result.lon)], 14)
  searchResults.value = []
  searchQuery.value = ''
}

function cerrarResultados() {
  setTimeout(() => { searchResults.value = [] }, 150)
}

// ── Capas ──────────────────────────────────────────────────

function switchLayer(layer: 'mapa' | 'satelite') {
  if (!map || activeLayer.value === layer) return
  if (layer === 'satelite') {
    osmLayer?.remove()
    satelliteLayer?.addTo(map)
    labelsLayer?.addTo(map)
  } else {
    satelliteLayer?.remove()
    labelsLayer?.remove()
    osmLayer?.addTo(map)
  }
  activeLayer.value = layer
}

// ── Polígono ───────────────────────────────────────────────

function loadPolygon(coords: [number, number][]) {
  if (!map) return
  if (polygonLayer) { map.removeLayer(polygonLayer); polygonLayer = null }
  if (coords.length < 3) return
  const latLngs = coords.map(([lat, lng]) => L.latLng(lat, lng))
  polygonLayer = L.polygon(latLngs, POLYGON_STYLE).addTo(map)
  polygonExists.value = true
}

function startDrawing() {
  if (!map) return
  if (polygonLayer) { map.removeLayer(polygonLayer); polygonLayer = null }
  polygonExists.value = false
  clearTemp()
  drawing.value = true
  vertexCount.value = 0
  map.getContainer().style.cursor = 'crosshair'
}

function addVertex(latlng: L.LatLng) {
  if (!map) return
  tempCoords.push(latlng)
  vertexCount.value = tempCoords.length

  const vm = L.circleMarker(latlng, {
    radius: 5, color: '#16a34a', fillColor: '#16a34a', fillOpacity: 1, weight: 2,
  }).addTo(map)
  tempMarkers.push(vm)

  if (tempPolyline) map.removeLayer(tempPolyline)
  if (tempCoords.length > 1) {
    tempPolyline = L.polyline(tempCoords, { color: '#16a34a', weight: 2, dashArray: '6,4' }).addTo(map)
  }
}

function closePolygon() {
  if (!map || tempCoords.length < 3) return
  const coords = tempCoords.map(ll => [ll.lat, ll.lng] as [number, number])
  clearTemp()
  drawing.value = false
  vertexCount.value = 0
  map.getContainer().style.cursor = ''
  loadPolygon(coords)
  emit('polygon', coords)
}

function cancelDrawing() {
  if (!map) return
  clearTemp()
  drawing.value = false
  vertexCount.value = 0
  map.getContainer().style.cursor = ''
  if (props.perimetro && props.perimetro.length >= 3) {
    loadPolygon(props.perimetro)
  }
}

function clearPolygon() {
  if (!map) return
  if (polygonLayer) { map.removeLayer(polygonLayer); polygonLayer = null }
  polygonExists.value = false
  emit('polygon', null)
}

function clearTemp() {
  if (!map) return
  tempMarkers.forEach(m => map!.removeLayer(m))
  tempMarkers = []
  if (tempPolyline) { map.removeLayer(tempPolyline); tempPolyline = null }
  tempCoords = []
}

// ── Montaje ────────────────────────────────────────────────

onMounted(() => {
  if (!mapEl.value) return

  const hasCoords = props.lat != null && props.lng != null
  const centerLat = hasCoords ? props.lat! : DEFAULT_LAT
  const centerLng = hasCoords ? props.lng! : DEFAULT_LNG
  const zoom      = hasCoords ? ZOOM_LOCATED : ZOOM_DEFAULT

  map = L.map(mapEl.value, { zoomControl: false }).setView([centerLat, centerLng], zoom)

  osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>', maxZoom: 19,
  })
  satelliteLayer = L.tileLayer(
    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
    { attribution: '© <a href="https://www.esri.com">Esri</a>', maxZoom: 19 }
  )
  labelsLayer = L.tileLayer(
    'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
    { maxZoom: 19, pane: 'shadowPane' }
  )
  satelliteLayer.addTo(map)
  labelsLayer.addTo(map)

  if (hasCoords) {
    marker = L.marker([props.lat!, props.lng!]).addTo(map)
  }

  if (props.perimetro && props.perimetro.length >= 3) {
    loadPolygon(props.perimetro)
  }

  map.on('click', async (e: L.LeafletMouseEvent) => {
    if (drawing.value) {
      addVertex(e.latlng)
      return
    }
    if (!props.editable) return
    const { lat, lng } = e.latlng
    if (marker) {
      marker.setLatLng([lat, lng])
    } else {
      marker = L.marker([lat, lng]).addTo(map!)
    }
    const direccion = await reverseGeocode(lat, lng)
    emit('pick', lat, lng, direccion)
  })

  map.on('dblclick', (e: L.LeafletMouseEvent) => {
    if (!drawing.value) return
    L.DomEvent.stopPropagation(e)
    L.DomEvent.preventDefault(e as unknown as Event)
    closePolygon()
  })

  document.addEventListener('fullscreenchange', onFullscreenChange)
})

watch([() => props.lat, () => props.lng], ([lat, lng]) => {
  if (!map || lat == null || lng == null) return
  if (marker) { marker.setLatLng([lat, lng]) } else { marker = L.marker([lat, lng]).addTo(map) }
  map.setView([lat, lng], ZOOM_LOCATED)
})

watch(() => props.perimetro, (coords) => {
  if (!map || drawing.value) return
  if (coords && coords.length >= 3) { loadPolygon(coords) } else {
    if (polygonLayer) { map.removeLayer(polygonLayer); polygonLayer = null }
    polygonExists.value = false
  }
})

onUnmounted(() => {
  document.removeEventListener('fullscreenchange', onFullscreenChange)
  map?.remove()
  map = null
})
</script>

<template>
  <div ref="wrapperEl" class="relative w-full h-full">

    <!-- Buscador (solo editable, top-left) -->
    <div v-if="editable" class="absolute top-2 left-2 right-12 z-[1000] flex flex-col gap-1" @click.stop>
      <div class="flex gap-1 shadow-md">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Buscar ubicación…"
          class="flex-1 px-3 py-1.5 text-sm bg-white border border-gray-300 rounded-l-lg focus:outline-none focus:ring-2 focus:ring-green-600"
          @keydown.enter.prevent="buscar"
          @blur="cerrarResultados"
        />
        <button type="button"
          class="px-3 py-1.5 bg-white border border-gray-300 border-l-0 rounded-r-lg text-sm hover:bg-gray-50 transition-colors"
          :disabled="searching" @click="buscar"
        >{{ searching ? '…' : '🔍' }}</button>
      </div>
      <div v-if="searchResults.length" class="bg-white border border-gray-200 rounded-lg shadow-xl overflow-hidden">
        <button v-for="r in searchResults" :key="r.lat + r.lon"
          type="button"
          class="w-full text-left px-3 py-2 text-xs text-gray-700 hover:bg-green-50 border-b border-gray-100 last:border-0 truncate"
          @mousedown.prevent="irA(r)"
        >{{ r.display_name }}</button>
      </div>
    </div>

    <!-- Botón pantalla completa (top-right) -->
    <div class="absolute top-2 right-2 z-[1000]" @click.stop>
      <button
        type="button"
        class="w-8 h-8 flex items-center justify-center bg-white border border-gray-300 rounded-lg shadow-md text-gray-700 hover:bg-gray-50 transition-colors"
        :title="isFullscreen ? 'Salir de pantalla completa' : 'Pantalla completa'"
        @click="toggleFullscreen"
      >
        <!-- Enter fullscreen -->
        <svg v-if="!isFullscreen" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="15" height="15" fill="currentColor">
          <path d="M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z"/>
        </svg>
        <!-- Exit fullscreen -->
        <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="15" height="15" fill="currentColor">
          <path d="M5 16h3v3h2v-5H5v2zm3-8H5v2h5V5H8v3zm6 11h2v-3h3v-2h-5v5zm2-11V5h-2v5h5V8h-3z"/>
        </svg>
      </button>
    </div>

    <!-- Controles de polígono — Dibujar / modo dibujo (top-right, bajo fullscreen) -->
    <div v-if="editable" class="absolute top-12 right-2 z-[1000] flex flex-col gap-1 items-end" @click.stop>
      <!-- Sin polígono, sin dibujo -->
      <button v-if="!drawing && !polygonExists"
        type="button"
        class="flex items-center gap-1.5 px-2.5 py-1.5 bg-white border border-gray-300 rounded-lg shadow-md text-xs font-medium text-gray-700 hover:bg-green-50 hover:border-green-400 transition-colors"
        @click="startDrawing"
      >
        ✏️ Dibujar perímetro
      </button>
      <!-- Modo dibujo activo -->
      <template v-if="drawing">
        <div class="bg-green-700 text-white text-xs px-2.5 py-1.5 rounded-lg shadow-md font-medium">
          {{ vertexCount === 0 ? 'Clic para añadir vértices' : vertexCount < 3 ? `${vertexCount} vértice${vertexCount > 1 ? 's' : ''} — añade más` : `${vertexCount} vértices` }}
        </div>
        <button v-if="vertexCount >= 3" type="button"
          class="px-2.5 py-1.5 bg-green-700 text-white rounded-lg shadow-md text-xs font-medium hover:bg-green-800 transition-colors"
          @click="closePolygon"
        >✓ Cerrar polígono</button>
        <button type="button"
          class="px-2.5 py-1.5 bg-white border border-gray-300 rounded-lg shadow-md text-xs font-medium text-gray-600 hover:bg-gray-50 transition-colors"
          @click="cancelDrawing"
        >✕ Cancelar</button>
      </template>
    </div>

    <!-- Zoom personalizado (centrado verticalmente, left) -->
    <div class="absolute left-2 top-1/2 -translate-y-1/2 z-[1000] flex flex-col gap-1" @click.stop>
      <button
        type="button"
        class="w-8 h-8 flex items-center justify-center bg-white border border-gray-300 rounded-lg shadow-md text-gray-700 text-lg font-light hover:bg-gray-50 transition-colors leading-none"
        title="Acercar"
        @click="zoomIn"
      >+</button>
      <button
        type="button"
        class="w-8 h-8 flex items-center justify-center bg-white border border-gray-300 rounded-lg shadow-md text-gray-700 text-lg font-light hover:bg-gray-50 transition-colors leading-none"
        title="Alejar"
        @click="zoomOut"
      >−</button>
    </div>

    <!-- Redibujar + Borrar perímetro (solo editable, bottom-right, sobre el selector de capa) -->
    <div v-if="editable && !drawing && polygonExists"
      class="absolute bottom-12 right-2 z-[1000] flex flex-col gap-1 items-end"
      @click.stop
    >
      <button type="button"
        class="px-2.5 py-1.5 bg-white border border-gray-300 rounded-lg shadow-md text-xs font-medium text-gray-700 hover:bg-green-50 hover:border-green-400 transition-colors"
        @click="startDrawing"
      >✏️ Redibujar</button>
      <button type="button"
        class="px-2.5 py-1.5 bg-white border border-red-300 rounded-lg shadow-md text-xs font-medium text-red-600 hover:bg-red-50 transition-colors"
        @click="clearPolygon"
      >🗑 Borrar perímetro</button>
    </div>

    <!-- Mapa -->
    <div ref="mapEl" class="w-full h-full" />

    <!-- Selector de capa (bottom-left) -->
    <div class="absolute bottom-6 left-2 z-[1000] flex rounded-lg overflow-hidden shadow-md border border-gray-300 text-xs font-medium" @click.stop>
      <button type="button"
        :class="['px-2.5 py-1.5 transition-colors', activeLayer === 'mapa' ? 'bg-green-700 text-white' : 'bg-white text-gray-700 hover:bg-gray-50']"
        @click="switchLayer('mapa')"
      >Mapa</button>
      <button type="button"
        :class="['px-2.5 py-1.5 transition-colors', activeLayer === 'satelite' ? 'bg-green-700 text-white' : 'bg-white text-gray-700 hover:bg-gray-50']"
        @click="switchLayer('satelite')"
      >Satélite</button>
    </div>
  </div>
</template>
