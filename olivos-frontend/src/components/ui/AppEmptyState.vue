<script setup lang="ts">
defineProps<{
  icon: 'parcelas' | 'tratamientos' | 'olivos' | 'produccion' | 'productos'
  title: string
  description?: string
}>()
</script>

<template>
  <div
    class="flex flex-col items-center justify-center py-16 px-8 text-center
           bg-white rounded-[var(--radius-card)] border border-border"
    style="box-shadow: var(--shadow-card);"
  >
    <!-- Illustration -->
    <div class="mb-8 select-none opacity-90">

      <!-- ── Parcelas ──────────────────────────────────────────────── -->
      <svg v-if="icon === 'parcelas'" width="220" height="165" viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- Sun -->
        <circle cx="130" cy="22" r="14" fill="#e8f2de"/>
        <circle cx="130" cy="22" r="9"  fill="#c8dba8"/>
        <!-- Far hills -->
        <path d="M0 78 Q28 54 56 64 Q84 74 112 60 Q136 50 160 58 L160 120 L0 120Z" fill="#e8f2de"/>
        <!-- Near ground -->
        <path d="M0 92 Q20 78 44 86 Q72 94 104 82 Q130 74 160 80 L160 120 L0 120Z" fill="#c8dba8" opacity="0.7"/>
        <!-- Ground line -->
        <line x1="0" y1="98" x2="160" y2="98" stroke="#c4b49a" stroke-width="1" opacity="0.4"/>

        <!-- Tree left -->
        <rect x="25" y="72" width="5" height="26" rx="2.5" fill="#8b6914"/>
        <ellipse cx="27" cy="62" rx="16" ry="18" fill="#4a6835" opacity="0.18"/>
        <ellipse cx="27" cy="62" rx="16" ry="18" stroke="#4a6835" stroke-width="1.5" fill="none"/>
        <ellipse cx="18" cy="67" rx="10" ry="13" fill="#355228" opacity="0.15"/>
        <ellipse cx="36" cy="66" rx="10" ry="13" fill="#355228" opacity="0.15"/>
        <!-- Olives on left tree -->
        <ellipse cx="22" cy="68" rx="2.5" ry="3" fill="#355228" opacity="0.6"/>
        <ellipse cx="32" cy="64" rx="2.5" ry="3" fill="#7aaa58" opacity="0.6"/>

        <!-- Tree center -->
        <rect x="75" y="64" width="5" height="24" rx="2.5" fill="#8b6914"/>
        <ellipse cx="77" cy="54" rx="15" ry="17" fill="#4a6835" opacity="0.18"/>
        <ellipse cx="77" cy="54" rx="15" ry="17" stroke="#4a6835" stroke-width="1.5" fill="none"/>
        <ellipse cx="68" cy="59" rx="9" ry="12" fill="#355228" opacity="0.15"/>
        <ellipse cx="86" cy="58" rx="9" ry="12" fill="#355228" opacity="0.15"/>
        <ellipse cx="72" cy="60" rx="2.5" ry="3" fill="#355228" opacity="0.6"/>

        <!-- Tree far-right (smaller/farther) -->
        <rect x="122" y="58" width="4" height="20" rx="2" fill="#8b6914" opacity="0.7"/>
        <ellipse cx="124" cy="49" rx="12" ry="14" fill="#4a6835" opacity="0.12"/>
        <ellipse cx="124" cy="49" rx="12" ry="14" stroke="#4a6835" stroke-width="1.2" fill="none" opacity="0.5"/>

        <!-- Dirt path -->
        <path d="M68 120 Q72 105 74 96" stroke="#c4b49a" stroke-width="10" stroke-linecap="round" opacity="0.35"/>
      </svg>

      <!-- ── Tratamientos ────────────────────────────────────────── -->
      <svg v-else-if="icon === 'tratamientos'" width="220" height="165" viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- Background glow -->
        <circle cx="80" cy="60" r="48" fill="#e8f2de" opacity="0.4"/>

        <!-- Olive branch stem -->
        <path d="M15 95 Q30 78 48 82 Q68 86 88 72 Q105 60 120 64" stroke="#4a6835" stroke-width="2.5" stroke-linecap="round" fill="none"/>

        <!-- Leaves on branch -->
        <ellipse cx="32" cy="80" rx="9" ry="5" fill="#4a6835" opacity="0.45" transform="rotate(-35 32 80)"/>
        <ellipse cx="52" cy="84" rx="9" ry="5" fill="#355228" opacity="0.4"  transform="rotate(20 52 84)"/>
        <ellipse cx="72" cy="76" rx="9" ry="5" fill="#4a6835" opacity="0.45" transform="rotate(-25 72 76)"/>
        <ellipse cx="90" cy="67" rx="9" ry="5" fill="#355228" opacity="0.4"  transform="rotate(10 90 67)"/>
        <ellipse cx="108" cy="62" rx="8" ry="4" fill="#4a6835" opacity="0.4"  transform="rotate(-15 108 62)"/>

        <!-- Olives on branch -->
        <circle cx="44" cy="86" r="4"   fill="#355228" opacity="0.65"/>
        <circle cx="66" cy="80" r="3.5" fill="#7aaa58" opacity="0.7"/>
        <circle cx="100" cy="66" r="3"  fill="#355228" opacity="0.6"/>

        <!-- Spray bottle -->
        <rect x="96" y="22" width="24" height="36" rx="5" fill="#4a6835" opacity="0.12"/>
        <rect x="96" y="22" width="24" height="36" rx="5" stroke="#4a6835" stroke-width="1.8"/>
        <!-- Bottle label area -->
        <rect x="100" y="30" width="16" height="10" rx="2" fill="#4a6835" opacity="0.15"/>
        <!-- Pump top -->
        <rect x="102" y="13" width="12" height="13" rx="3" fill="#355228" opacity="0.25"/>
        <rect x="102" y="13" width="12" height="13" rx="3" stroke="#355228" stroke-width="1.5"/>
        <!-- Nozzle -->
        <path d="M114 17 L124 11" stroke="#355228" stroke-width="2" stroke-linecap="round"/>
        <rect x="122" y="8" width="6" height="4" rx="2" fill="#355228" opacity="0.5"/>

        <!-- Spray droplets -->
        <circle cx="135" cy="8"  r="3"   fill="#7aaa58" opacity="0.8"/>
        <circle cx="143" cy="15" r="2.5" fill="#7aaa58" opacity="0.65"/>
        <circle cx="140" cy="4"  r="2"   fill="#7aaa58" opacity="0.5"/>
        <circle cx="148" cy="22" r="2"   fill="#7aaa58" opacity="0.55"/>
        <circle cx="150" cy="10" r="1.5" fill="#4a6835" opacity="0.4"/>
        <circle cx="138" cy="24" r="1.5" fill="#4a6835" opacity="0.45"/>
      </svg>

      <!-- ── Olivos ──────────────────────────────────────────────── -->
      <svg v-else-if="icon === 'olivos'" width="220" height="165" viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- Ground shadow -->
        <ellipse cx="80" cy="103" rx="52" ry="7" fill="#e0d5c0" opacity="0.5"/>

        <!-- Trunk -->
        <path d="M80 103 Q76 88 81 74 Q85 63 78 48" stroke="#8b6914" stroke-width="7" stroke-linecap="round" fill="none"/>
        <!-- Branch left low -->
        <path d="M79 80 Q65 72 52 68" stroke="#8b6914" stroke-width="4" stroke-linecap="round" fill="none"/>
        <!-- Branch right -->
        <path d="M81 86 Q96 78 108 76" stroke="#8b6914" stroke-width="4" stroke-linecap="round" fill="none"/>
        <!-- Branch top left -->
        <path d="M79 68 Q66 58 56 52" stroke="#8b6914" stroke-width="3.5" stroke-linecap="round" fill="none"/>
        <!-- Branch top right -->
        <path d="M80 62 Q92 52 102 46" stroke="#8b6914" stroke-width="3" stroke-linecap="round" fill="none"/>

        <!-- Canopy layers (back to front) -->
        <ellipse cx="78" cy="38" rx="34" ry="36" fill="#4a6835" opacity="0.10"/>
        <ellipse cx="78" cy="38" rx="34" ry="36" stroke="#4a6835" stroke-width="1.5" fill="none" opacity="0.3"/>
        <ellipse cx="58" cy="46" rx="22" ry="26" fill="#355228" opacity="0.12"/>
        <ellipse cx="98" cy="44" rx="22" ry="26" fill="#355228" opacity="0.12"/>
        <ellipse cx="78" cy="30" rx="24" ry="22" fill="#7aaa58" opacity="0.14"/>
        <ellipse cx="64" cy="36" rx="16" ry="18" fill="#4a6835" opacity="0.12"/>
        <ellipse cx="92" cy="35" rx="16" ry="18" fill="#4a6835" opacity="0.10"/>

        <!-- Olives hanging -->
        <ellipse cx="58" cy="58" rx="3.5" ry="4.5" fill="#355228" opacity="0.7"/>
        <line x1="58" y1="53" x2="57" y2="56" stroke="#4a6835" stroke-width="1.2" stroke-linecap="round"/>
        <ellipse cx="90" cy="52" rx="3.5" ry="4.5" fill="#4a6835" opacity="0.75"/>
        <line x1="90" y1="47" x2="89" y2="50" stroke="#4a6835" stroke-width="1.2" stroke-linecap="round"/>
        <ellipse cx="75" cy="62" rx="3" ry="4"   fill="#7aaa58" opacity="0.7"/>
        <line x1="75" y1="58" x2="74" y2="60" stroke="#4a6835" stroke-width="1.2" stroke-linecap="round"/>
        <ellipse cx="100" cy="60" rx="3" ry="4"  fill="#355228" opacity="0.65"/>
        <ellipse cx="62" cy="45" rx="2.5" ry="3.5" fill="#7aaa58" opacity="0.6"/>

        <!-- Grass tufts -->
        <path d="M34 103 Q36 95 38 103" stroke="#4a6835" stroke-width="2" fill="none" stroke-linecap="round" opacity="0.45"/>
        <path d="M40 103 Q43 93 46 103" stroke="#4a6835" stroke-width="2" fill="none" stroke-linecap="round" opacity="0.4"/>
        <path d="M112 103 Q114 96 116 103" stroke="#4a6835" stroke-width="2" fill="none" stroke-linecap="round" opacity="0.45"/>
        <path d="M118 103 Q121 94 124 103" stroke="#4a6835" stroke-width="2" fill="none" stroke-linecap="round" opacity="0.4"/>
      </svg>

      <!-- ── Producción ──────────────────────────────────────────── -->
      <svg v-else-if="icon === 'produccion'" width="220" height="165" viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- Base plate -->
        <rect x="56" y="102" width="48" height="8" rx="4" fill="#c4b49a"/>
        <!-- Stand -->
        <rect x="77" y="52" width="6" height="52" rx="3" fill="#8b6914" opacity="0.75"/>
        <!-- Scale beam -->
        <rect x="32" y="50" width="96" height="5" rx="2.5" fill="#4a6835" opacity="0.65"/>
        <!-- Pivot pin -->
        <circle cx="80" cy="52" r="5" fill="#4a6835"/>
        <circle cx="80" cy="52" r="2.5" fill="#355228"/>

        <!-- Left pan strings -->
        <line x1="38" y1="55" x2="24" y2="76" stroke="#4a6835" stroke-width="1.2" opacity="0.6"/>
        <line x1="38" y1="55" x2="56" y2="76" stroke="#4a6835" stroke-width="1.2" opacity="0.6"/>
        <!-- Left pan -->
        <path d="M20 76 Q40 88 60 76" stroke="#4a6835" stroke-width="2" fill="#e8f2de" opacity="0.9"/>
        <path d="M20 76 Q40 88 60 76 L60 80 Q40 92 20 80Z" fill="#e8f2de" stroke="#4a6835" stroke-width="1.5"/>

        <!-- Right pan strings -->
        <line x1="122" y1="55" x2="108" y2="76" stroke="#4a6835" stroke-width="1.2" opacity="0.6"/>
        <line x1="122" y1="55" x2="140" y2="76" stroke="#4a6835" stroke-width="1.2" opacity="0.6"/>
        <!-- Right pan -->
        <path d="M104 76 Q124 88 144 76 L144 80 Q124 92 104 80Z" fill="#e8f2de" stroke="#4a6835" stroke-width="1.5"/>

        <!-- Olives in left pan (loaded) -->
        <circle cx="30"  cy="74" r="5"   fill="#355228" opacity="0.7"/>
        <circle cx="40"  cy="71" r="5.5" fill="#4a6835" opacity="0.75"/>
        <circle cx="50"  cy="73" r="4.5" fill="#355228" opacity="0.65"/>
        <circle cx="35"  cy="66" r="4"   fill="#7aaa58" opacity="0.7"/>
        <circle cx="46"  cy="66" r="4"   fill="#4a6835" opacity="0.65"/>

        <!-- kg label on right pan -->
        <text x="116" y="74" font-size="11" fill="#4a6835" opacity="0.7" font-family="system-ui, sans-serif" font-weight="700" text-anchor="middle">kg</text>

        <!-- Small olive branch decoration -->
        <path d="M10 108 Q20 100 30 104 Q38 107 46 102" stroke="#4a6835" stroke-width="1.5" stroke-linecap="round" fill="none" opacity="0.4"/>
        <ellipse cx="22" cy="102" rx="5" ry="3" fill="#4a6835" opacity="0.25" transform="rotate(-20 22 102)"/>
        <ellipse cx="36" cy="104" rx="5" ry="3" fill="#355228" opacity="0.25" transform="rotate(15 36 104)"/>
      </svg>

      <!-- ── Productos ─────────────────────────────────────────────── -->
      <svg v-else-if="icon === 'productos'" width="220" height="165" viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- Shelf plank -->
        <rect x="20" y="88" width="120" height="7" rx="3.5" fill="#c4b49a" opacity="0.7"/>

        <!-- Bottle left (tall) -->
        <rect x="36" y="48" width="18" height="40" rx="4" fill="#4a6835" opacity="0.15"/>
        <rect x="36" y="48" width="18" height="40" rx="4" stroke="#4a6835" stroke-width="1.6"/>
        <!-- bottle neck -->
        <rect x="41" y="38" width="8" height="13" rx="3" fill="#4a6835" opacity="0.20"/>
        <rect x="41" y="38" width="8" height="13" rx="3" stroke="#4a6835" stroke-width="1.5"/>
        <!-- cap -->
        <rect x="40" y="33" width="10" height="7" rx="3" fill="#355228" opacity="0.55"/>
        <!-- label -->
        <rect x="39" y="58" width="12" height="14" rx="2" fill="#e8f2de"/>
        <line x1="41" y1="62" x2="49" y2="62" stroke="#4a6835" stroke-width="1.2" stroke-linecap="round" opacity="0.5"/>
        <line x1="41" y1="66" x2="47" y2="66" stroke="#4a6835" stroke-width="1.2" stroke-linecap="round" opacity="0.4"/>

        <!-- Jar center (short/wide) -->
        <rect x="64" y="58" width="28" height="30" rx="5" fill="#7aaa58" opacity="0.12"/>
        <rect x="64" y="58" width="28" height="30" rx="5" stroke="#4a6835" stroke-width="1.8"/>
        <!-- jar lid -->
        <rect x="62" y="52" width="32" height="9" rx="4" fill="#355228" opacity="0.30"/>
        <rect x="62" y="52" width="32" height="9" rx="4" stroke="#355228" stroke-width="1.4"/>
        <!-- label -->
        <rect x="68" y="65" width="20" height="14" rx="2.5" fill="#e8f2de"/>
        <!-- olive icon inside label -->
        <circle cx="75" cy="71" r="3.5" fill="#355228" opacity="0.4"/>
        <ellipse cx="78" cy="69" rx="2" ry="1.2" fill="#4a6835" opacity="0.3" transform="rotate(-20 78 69)"/>

        <!-- Bottle right (medium) -->
        <rect x="104" y="55" width="20" height="33" rx="4" fill="#4a6835" opacity="0.12"/>
        <rect x="104" y="55" width="20" height="33" rx="4" stroke="#4a6835" stroke-width="1.6"/>
        <!-- neck -->
        <rect x="109" y="46" width="10" height="12" rx="3" fill="#4a6835" opacity="0.18"/>
        <rect x="109" y="46" width="10" height="12" rx="3" stroke="#4a6835" stroke-width="1.4"/>
        <!-- cap -->
        <rect x="108" y="41" width="12" height="7" rx="3" fill="#7aaa58" opacity="0.55"/>
        <!-- label -->
        <rect x="107" y="64" width="14" height="12" rx="2" fill="#e8f2de"/>
        <line x1="109" y1="68" x2="119" y2="68" stroke="#4a6835" stroke-width="1.2" stroke-linecap="round" opacity="0.5"/>
        <line x1="110" y1="72" x2="117" y2="72" stroke="#4a6835" stroke-width="1.2" stroke-linecap="round" opacity="0.4"/>

        <!-- Small sparkles above -->
        <circle cx="82" cy="22" r="2.5" fill="#7aaa58" opacity="0.55"/>
        <circle cx="92" cy="16" r="1.8" fill="#4a6835" opacity="0.4"/>
        <circle cx="72" cy="18" r="1.5" fill="#7aaa58" opacity="0.45"/>
        <path d="M88 28 L89.2 25 L90.4 28 L93.5 28 L91 30 L92 33 L89.2 31 L86.4 33 L87.4 30 L85 28Z" fill="#c8dba8" opacity="0.7"/>
      </svg>

    </div>

    <h3 class="text-lg font-bold text-ink mb-2 tracking-tight">{{ title }}</h3>
    <p v-if="description" class="text-sm text-ink-muted mb-6 max-w-xs leading-relaxed">
      {{ description }}
    </p>
    <slot />
  </div>
</template>
