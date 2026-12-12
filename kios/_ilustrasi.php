<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA KIOS — Ilustrasi SVG (tanpa internet, tajam di semua layar)
|--------------------------------------------------------------------------
| Digambar untuk latar bergradasi (biru / hijau / biru tua) di kartu kios.
*/

/** Mesin kios mencetak surat bercap */
function ilustrasi_surat()
{
    return <<<'SVG'
<svg viewBox="0 0 400 280" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi surat desa dicetak">
  <defs>
    <radialGradient id="sGlow" cx="50%" cy="45%" r="50%"><stop offset="0" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>
    <linearGradient id="sBadan" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#D9E5FF"/></linearGradient>
    <linearGradient id="sDepan" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0B1B4D"/><stop offset="1" stop-color="#14307F"/></linearGradient>
    <linearGradient id="sKertas" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#F1F5FF"/></linearGradient>
    <linearGradient id="sCap" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6FE3FF"/><stop offset="1" stop-color="#1A5CF5"/></linearGradient>
    <filter id="sBayang" x="-30%" y="-30%" width="160%" height="160%"><feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="#06123A" flood-opacity=".35"/></filter>
  </defs>
  <circle cx="200" cy="128" r="128" fill="url(#sGlow)"/>
  <circle cx="200" cy="128" r="92" fill="none" stroke="#fff" stroke-opacity=".18" stroke-dasharray="3 9"/>
  <ellipse cx="200" cy="254" rx="118" ry="10" fill="#06123A" opacity=".25"/>

  <!-- kertas surat keluar dari mesin -->
  <g filter="url(#sBayang)" transform="rotate(-4 200 110)">
    <rect x="132" y="22" width="136" height="168" rx="12" fill="url(#sKertas)"/>
    <rect x="148" y="40" width="22" height="22" rx="6" fill="#1A5CF5"/>
    <path d="M152 56l7-8 7 8" stroke="#fff" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
    <rect x="178" y="42" width="72" height="7" rx="3.5" fill="#1A5CF5"/>
    <rect x="178" y="55" width="48" height="5" rx="2.5" fill="#B8CBF5"/>
    <rect x="148" y="78" width="104" height="5" rx="2.5" fill="#D4DEF2"/>
    <rect x="148" y="91" width="92" height="5" rx="2.5" fill="#D4DEF2"/>
    <rect x="148" y="104" width="100" height="5" rx="2.5" fill="#D4DEF2"/>
    <rect x="148" y="117" width="70" height="5" rx="2.5" fill="#D4DEF2"/>
    <circle cx="226" cy="156" r="18" fill="none" stroke="url(#sCap)" stroke-width="4" opacity=".9"/>
    <circle cx="226" cy="156" r="10" fill="url(#sCap)" opacity=".85"/>
    <path d="M150 162c8-10 14 6 22-4s12 4 20-2" stroke="#0B1B4D" stroke-width="2.4" fill="none" stroke-linecap="round"/>
  </g>

  <!-- mesin kios / printer -->
  <g filter="url(#sBayang)">
    <rect x="96" y="160" width="208" height="84" rx="22" fill="url(#sBadan)"/>
    <rect x="96" y="160" width="208" height="30" rx="15" fill="#fff"/>
    <rect x="120" y="170" width="160" height="12" rx="6" fill="url(#sDepan)"/>
    <rect x="118" y="204" width="70" height="8" rx="4" fill="#B8CBF5"/>
    <rect x="118" y="220" width="46" height="8" rx="4" fill="#D4DEF2"/>
    <circle cx="272" cy="216" r="13" fill="url(#sDepan)"/>
    <circle cx="272" cy="216" r="5.5" fill="#34E0A1"/>
  </g>

  <!-- lencana cek -->
  <g filter="url(#sBayang)">
    <circle cx="300" cy="66" r="26" fill="#0E9F6E"/>
    <path d="M288 66l8 8 16-17" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
  </g>
  <!-- pena -->
  <g transform="rotate(38 96 92)">
    <rect x="70" y="84" width="58" height="12" rx="6" fill="#FFD166"/>
    <rect x="70" y="84" width="14" height="12" rx="4" fill="#0B1B4D"/>
    <path d="M128 84l14 6-14 6z" fill="#F4B740"/>
  </g>
  <!-- kilau -->
  <path d="M74 168l4 10 10 4-10 4-4 10-4-10-10-4 10-4z" fill="#fff" opacity=".9"/>
  <path d="M334 132l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="#fff" opacity=".8"/>
  <circle cx="344" cy="198" r="4" fill="#fff" opacity=".6"/>
  <circle cx="62" cy="110" r="3" fill="#fff" opacity=".6"/>
</svg>
SVG;
}

/** Kartu penerima, kotak bantuan, koin, dan perisai perlindungan */
function ilustrasi_bantuan()
{
    return <<<'SVG'
<svg viewBox="0 0 400 280" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi bantuan sosial">
  <defs>
    <radialGradient id="bGlow" cx="50%" cy="45%" r="50%"><stop offset="0" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>
    <linearGradient id="bKotak" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#DDF5EA"/></linearGradient>
    <linearGradient id="bTutup" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#EFFAF4"/></linearGradient>
    <linearGradient id="bPita" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFD166"/><stop offset="1" stop-color="#F4A100"/></linearGradient>
    <linearGradient id="bKartu" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1A5CF5"/><stop offset="1" stop-color="#0B1B4D"/></linearGradient>
    <linearGradient id="bKoin" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFE29A"/><stop offset="1" stop-color="#F4B740"/></linearGradient>
    <linearGradient id="bPerisai" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6FE3FF"/><stop offset="1" stop-color="#0EB5D8"/></linearGradient>
    <filter id="bBayang" x="-30%" y="-30%" width="160%" height="160%"><feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="#04301F" flood-opacity=".35"/></filter>
  </defs>
  <circle cx="200" cy="130" r="128" fill="url(#bGlow)"/>
  <circle cx="200" cy="130" r="92" fill="none" stroke="#fff" stroke-opacity=".18" stroke-dasharray="3 9"/>
  <ellipse cx="200" cy="254" rx="122" ry="10" fill="#04301F" opacity=".25"/>

  <!-- kartu penerima (KKS) -->
  <g filter="url(#bBayang)" transform="rotate(-12 110 120)">
    <rect x="44" y="84" width="140" height="88" rx="14" fill="url(#bKartu)"/>
    <rect x="58" y="102" width="26" height="20" rx="5" fill="#FFD166"/>
    <path d="M64 102v20M78 102v20M58 112h26" stroke="#F4A100" stroke-width="1.5"/>
    <rect x="58" y="138" width="80" height="7" rx="3.5" fill="#fff" opacity=".85"/>
    <rect x="58" y="151" width="52" height="6" rx="3" fill="#fff" opacity=".45"/>
    <circle cx="160" cy="108" r="9" fill="#fff" opacity=".25"/><circle cx="170" cy="108" r="9" fill="#fff" opacity=".35"/>
  </g>

  <!-- kotak bantuan -->
  <g filter="url(#bBayang)">
    <rect x="150" y="128" width="132" height="112" rx="16" fill="url(#bKotak)"/>
    <rect x="140" y="106" width="152" height="34" rx="12" fill="url(#bTutup)"/>
    <rect x="204" y="106" width="24" height="134" fill="url(#bPita)"/>
    <path d="M216 106c-8-26-44-30-40-8 3 14 28 10 40 8zM216 106c8-26 44-30 40-8-3 14-28 10-40 8z" fill="url(#bPita)"/>
    <circle cx="216" cy="104" r="7" fill="#F4A100"/>
    <path d="M170 176l12-10 12 10-12 10z" fill="#0E9F6E" opacity=".25"/>
    <rect x="240" y="168" width="28" height="6" rx="3" fill="#0E9F6E" opacity=".25"/>
    <rect x="240" y="180" width="18" height="6" rx="3" fill="#0E9F6E" opacity=".2"/>
  </g>

  <!-- tumpukan koin -->
  <g filter="url(#bBayang)">
    <ellipse cx="318" cy="232" rx="26" ry="9" fill="#E8A200"/>
    <rect x="292" y="214" width="52" height="18" fill="#F4B740"/>
    <ellipse cx="318" cy="214" rx="26" ry="9" fill="url(#bKoin)"/>
    <rect x="292" y="198" width="52" height="16" fill="#F4B740"/>
    <ellipse cx="318" cy="198" rx="26" ry="9" fill="url(#bKoin)"/>
    <circle cx="336" cy="160" r="20" fill="url(#bKoin)"/>
    <text x="336" y="166" text-anchor="middle" font-family="Arial" font-weight="700" font-size="16" fill="#B37800">Rp</text>
  </g>

  <!-- perisai perlindungan sosial -->
  <g filter="url(#bBayang)">
    <path d="M300 34l28 10v20c0 18-12 30-28 36-16-6-28-18-28-36V44z" fill="url(#bPerisai)"/>
    <path d="M288 66l8 8 16-17" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
  </g>
  <!-- hati -->
  <path d="M96 216c-10-8-22-16-22-28 0-8 6-13 12-13 5 0 8 3 10 6 2-3 5-6 10-6 6 0 12 5 12 13 0 12-12 20-22 28z" fill="#FF7A90" filter="url(#bBayang)"/>
  <!-- kilau -->
  <path d="M120 44l4 10 10 4-10 4-4 10-4-10-10-4 10-4z" fill="#fff" opacity=".9"/>
  <path d="M356 100l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="#fff" opacity=".8"/>
  <circle cx="58" cy="60" r="4" fill="#fff" opacity=".6"/>
  <circle cx="250" cy="40" r="3" fill="#fff" opacity=".6"/>
</svg>
SVG;
}

/** Kartu e-KTP ditempel ke pembaca NFC (halaman awal kios) */
function ilustrasi_nfc()
{
    return <<<'SVG'
<svg viewBox="0 0 400 260" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi menempelkan kartu ke pembaca NFC">
  <defs>
    <radialGradient id="nGlow" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#6FE3FF" stop-opacity=".35"/><stop offset="1" stop-color="#6FE3FF" stop-opacity="0"/></radialGradient>
    <linearGradient id="nAlat" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#D9E5FF"/></linearGradient>
    <linearGradient id="nKartu" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#EAF6FF"/><stop offset="1" stop-color="#BFE6FF"/></linearGradient>
    <filter id="nBayang" x="-30%" y="-30%" width="160%" height="160%"><feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="#06123A" flood-opacity=".4"/></filter>
  </defs>
  <circle cx="200" cy="140" r="120" fill="url(#nGlow)"/>
  <ellipse cx="200" cy="238" rx="110" ry="9" fill="#06123A" opacity=".3"/>
  <!-- pembaca -->
  <g filter="url(#nBayang)">
    <rect x="110" y="150" width="180" height="78" rx="22" fill="url(#nAlat)"/>
    <rect x="150" y="166" width="100" height="10" rx="5" fill="#B8CBF5"/>
    <circle cx="200" cy="204" r="12" fill="#1A5CF5"/>
    <circle cx="200" cy="204" r="5" fill="#34E0A1"/>
  </g>
  <!-- gelombang NFC -->
  <g fill="none" stroke="#6FE3FF" stroke-width="5" stroke-linecap="round">
    <path d="M150 128a62 62 0 0 1 100 0" opacity=".9"><animate attributeName="opacity" values=".9;.2;.9" dur="1.8s" repeatCount="indefinite"/></path>
    <path d="M128 112a92 92 0 0 1 144 0" opacity=".6"><animate attributeName="opacity" values=".6;.15;.6" dur="1.8s" begin=".3s" repeatCount="indefinite"/></path>
    <path d="M106 96a122 122 0 0 1 188 0" opacity=".35"><animate attributeName="opacity" values=".35;.08;.35" dur="1.8s" begin=".6s" repeatCount="indefinite"/></path>
  </g>
  <!-- kartu KTP -->
  <g filter="url(#nBayang)" transform="rotate(-8 200 70)">
    <rect x="132" y="22" width="136" height="86" rx="12" fill="url(#nKartu)"/>
    <rect x="132" y="22" width="136" height="20" rx="10" fill="#1A5CF5"/>
    <rect x="132" y="34" width="136" height="8" fill="#1A5CF5"/>
    <rect x="146" y="50" width="38" height="46" rx="8" fill="#fff"/>
    <circle cx="165" cy="66" r="9" fill="#9DB7F2"/>
    <path d="M151 92c3-10 9-14 14-14s11 4 14 14" fill="#9DB7F2"/>
    <rect x="194" y="54" width="60" height="7" rx="3.5" fill="#1A5CF5" opacity=".8"/>
    <rect x="194" y="68" width="48" height="6" rx="3" fill="#7FA2E8"/>
    <rect x="194" y="80" width="56" height="6" rx="3" fill="#7FA2E8"/>
    <rect x="236" y="88" width="20" height="14" rx="3" fill="#FFD166"/>
  </g>
  <path d="M84 70l4 10 10 4-10 4-4 10-4-10-10-4 10-4z" fill="#fff" opacity=".9"/>
  <path d="M322 168l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="#fff" opacity=".8"/>
  <circle cx="330" cy="70" r="4" fill="#fff" opacity=".6"/>
</svg>
SVG;
}
