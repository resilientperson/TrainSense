@props(['size' => 32, 'withText' => true])
<span class="ts-brand" style="display:inline-flex;align-items:center;gap:10px;">
  <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 64 64" fill="none" aria-hidden="true" style="flex-shrink:0;display:block;border-radius:{{ max(8, intval($size * 0.24)) }}px;box-shadow:0 1px 3px rgba(20,40,98,0.22);">
    <defs>
      <linearGradient id="ts-bg-{{ $size }}" x1="8" y1="4" x2="56" y2="60" gradientUnits="userSpaceOnUse">
        <stop offset="0%" stop-color="#2548AD"/>
        <stop offset="100%" stop-color="#142862"/>
      </linearGradient>
      <linearGradient id="ts-acc-{{ $size }}" x1="34" y1="30" x2="54" y2="44" gradientUnits="userSpaceOnUse">
        <stop offset="0%" stop-color="#38BDF8"/>
        <stop offset="100%" stop-color="#2DD4BF"/>
      </linearGradient>
    </defs>
    <rect width="64" height="64" rx="15" fill="url(#ts-bg-{{ $size }})"/>
    <rect x="1.5" y="1.5" width="61" height="61" rx="13.5" stroke="#FFFFFF" stroke-opacity="0.14" stroke-width="1.5"/>
    <path d="M13 18.5C13 17.12 14.12 16 15.5 16H48.5C49.88 16 51 17.12 51 18.5V22.5C51 23.88 49.88 25 48.5 25H34.5V46.5C34.5 47.88 33.38 49 32 49H27.5C26.12 49 25 47.88 25 46.5V25H15.5C14.12 25 13 23.88 13 22.5V18.5Z" fill="#FFFFFF"/>
    <path d="M36.5 39H40.5L43.5 31.5L47 43L50 36.5H53.5" stroke="url(#ts-acc-{{ $size }})" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>
  @if ($withText)
    <span class="logo-wordmark">Train<b>Sense</b></span>
  @endif
</span>
