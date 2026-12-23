{{-- The shop's own drawings, shown until a product has photos. --}}
@props(["name" => "jar"])
<svg viewBox="0 0 200 200" aria-hidden="true" {{ $attributes }}>
    <ellipse cx="100" cy="176" rx="58" ry="7" fill="#173F2A" opacity=".1" />
    @switch($name)
        @case("bottle")
      
            <rect x="86" y="26" width="28" height="14" rx="3" fill="#23613F" />
            <path d="M88 40h24v14l14 18v92a8 8 0 0 1-8 8H82a8 8 0 0 1-8-8V72l14-18Z" fill="#D9962A" />
            <path d="M82 80v76" stroke="#FFFFFF" stroke-opacity=".35" stroke-width="6" stroke-linecap="round" />
            <rect x="84" y="98" width="32" height="40" rx="4" fill="#FBF7EC" />
            <path d="M93 123c0-8 5-12 13-13-1 8-5 12-13 13Z" fill="#23613F" />
            @break
        @case("jar")
      
            <rect x="62" y="40" width="76" height="18" rx="5" fill="#23613F" />
            <path d="M58 62h84a6 6 0 0 1 6 6v94a10 10 0 0 1-10 10H62a10 10 0 0 1-10-10V68a6 6 0 0 1 6-6Z" fill="#C9821C" />
            <path d="M58 62h84a6 6 0 0 1 6 6v10H52V68a6 6 0 0 1 6-6Z" fill="#EDB54C" opacity=".7" />
            <path d="M64 86v70" stroke="#FFFFFF" stroke-opacity=".3" stroke-width="6" stroke-linecap="round" />
            <rect x="76" y="100" width="48" height="40" rx="4" fill="#FBF7EC" />
            <path d="M93 125c0-8 5-12 13-13-1 8-5 12-13 13Z" fill="#23613F" />
            @break
        @case("ghee")
      
            <rect x="60" y="54" width="80" height="16" rx="5" fill="#23613F" />
            <path d="M56 72h88v88a12 12 0 0 1-12 12H68a12 12 0 0 1-12-12Z" fill="#F1D27C" />
            <path d="M64 84v72" stroke="#FFFFFF" stroke-opacity=".45" stroke-width="6" stroke-linecap="round" />
            <rect x="78" y="104" width="44" height="36" rx="4" fill="#FBF7EC" />
            <path d="M93 127c0-8 5-12 13-13-1 8-5 12-13 13Z" fill="#23613F" />
            @break
        @case("pickle")
      
            <rect x="68" y="34" width="64" height="16" rx="5" fill="#23613F" />
            <path d="M66 52h68l8 12v98a10 10 0 0 1-10 10H68a10 10 0 0 1-10-10V64Z" fill="#A8461E" />
            <g fill="#EDB54C">
              <path d="M74 80c8-4 18-2 20 6s-8 10-16 8-8-12-4-14Z" />
              <path d="M108 92c8-6 20-2 20 6s-10 10-18 8-6-10-2-14Z" />
              <path d="M82 116c8-4 18 0 18 8s-10 8-16 6-6-12-2-14Z" />
            </g>
            <path d="M68 70v84" stroke="#FFFFFF" stroke-opacity=".25" stroke-width="5" stroke-linecap="round" />
            <rect x="74" y="138" width="52" height="22" rx="4" fill="#FBF7EC" />
            @break
        @case("gur")
      
            <ellipse cx="100" cy="150" rx="62" ry="18" fill="#8A5426" />
            <path d="M38 132c0-10 28-18 62-18s62 8 62 18v18c0 10-28 18-62 18s-62-8-62-18Z" fill="#8A5426" />
            <ellipse cx="100" cy="132" rx="62" ry="18" fill="#B5793A" />
            <ellipse cx="100" cy="104" rx="48" ry="14" fill="#8A5426" />
            <path d="M52 92c0-8 22-14 48-14s48 6 48 14v12c0 8-22 14-48 14s-48-6-48-14Z" fill="#8A5426" />
            <ellipse cx="100" cy="92" rx="48" ry="14" fill="#B5793A" />
            <path d="M78 88c8-3 20-3 30 0" stroke="#FFFFFF" stroke-opacity=".35" stroke-width="3" stroke-linecap="round" fill="none" />
            @break
        @case("muri")
      
            <path d="M52 64h96l-8 104H60Z" fill="#E6D9B8" />
            <path d="M52 64h96v16H52Z" fill="#23613F" />
            <g fill="#FBF7EC" stroke="#D3C39C" stroke-width="1.2">
              <ellipse cx="78" cy="56" rx="9" ry="5" />
              <ellipse cx="98" cy="50" rx="9" ry="5" transform="rotate(-20 98 50)" />
              <ellipse cx="118" cy="56" rx="9" ry="5" transform="rotate(15 118 56)" />
              <ellipse cx="88" cy="44" rx="8" ry="4.5" transform="rotate(25 88 44)" />
              <ellipse cx="110" cy="42" rx="8" ry="4.5" />
            </g>
            <rect x="74" y="104" width="52" height="36" rx="4" fill="#FBF7EC" />
            <path d="M93 128c0-8 5-12 13-13-1 8-5 12-13 13Z" fill="#23613F" />
            @break
        @case("fish")
      
            <path d="M30 104c20-30 68-40 110-24l18-20c4 16 4 32 0 48 0 0 0 0 0 0-2 14-2 28 0 40l-18-20c-42 16-90 6-110-24Z" fill="#C9D3D6" />
            <path d="M30 104c20-30 68-40 110-24l2 4c-40-10-84-2-112 20Z" fill="#FFFFFF" opacity=".55" />
            <path d="M30 104c20 30 68 40 110 24l2-2c-40 10-84 2-112-22Z" fill="#8C9BA1" opacity=".6" />
            <path d="M62 86c6 10 6 26 0 36" stroke="#8C9BA1" stroke-width="3" fill="none" stroke-linecap="round" />
            <circle cx="46" cy="98" r="5" fill="#24302A" />
            <circle cx="47.5" cy="96.5" r="1.6" fill="#FFFFFF" />
            @break
        @case("prawn")
      
            <path d="M150 70c-30-26-90-20-100 24-8 34 26 60 60 50l-6-14c-24 4-42-12-36-34 8-28 50-32 72-14Z" fill="#E58A5A" />
            <g stroke="#C4643A" stroke-width="3" fill="none" stroke-linecap="round">
              <path d="M76 70c4 10 4 22 0 32" />
              <path d="M96 64c4 12 4 24 0 36" />
              <path d="M116 66c4 10 4 20 0 30" />
            </g>
            <path d="M104 130l-14 22 26-6Z" fill="#C4643A" />
            <circle cx="142" cy="72" r="4" fill="#24302A" />
            <path d="M150 68c14-14 26-22 36-26M148 74c16-6 28-6 38-4" stroke="#C4643A" stroke-width="2.5" fill="none" stroke-linecap="round" />
            @break
        @case("stem")
      
            <g transform="rotate(-18 100 110)">
              <rect x="40" y="76" width="120" height="22" rx="11" fill="#B5793A" />
              <rect x="40" y="76" width="120" height="7" rx="3.5" fill="#FFFFFF" opacity=".25" />
              <rect x="88" y="74" width="8" height="26" rx="3" fill="#8A5426" />
            </g>
            <g transform="rotate(8 100 130)">
              <rect x="34" y="118" width="132" height="24" rx="12" fill="#7C6A3A" />
              <rect x="34" y="118" width="132" height="7" rx="3.5" fill="#FFFFFF" opacity=".2" />
              <rect x="70" y="116" width="8" height="28" rx="3" fill="#8A5426" />
              <rect x="124" y="116" width="8" height="28" rx="3" fill="#8A5426" />
            </g>
            <path d="M150 64c10-12 22-14 30-10-6 10-18 14-30 10Z" fill="#23613F" />
            @break
        @case("mango")
      
            <path d="M118 58c30-6 52 18 48 52-4 32-30 50-54 42-20-7-26-30-18-56 5-18 10-34 24-38Z" fill="#8DB23A" />
            <path d="M150 74c10 10 14 24 10 38" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" opacity=".25" fill="none" />
            <path d="M70 74c32-10 58 12 58 48 0 32-24 52-50 48-24-4-36-26-32-52 3-22 8-38 24-44Z" fill="#EDB54C" />
            <path d="M70 74c32-10 58 12 58 48 0 8-2 16-5 22-6-30-26-52-57-60 1-4 2-7 4-10Z" fill="#E3A23A" opacity=".55" />
            <path d="M58 98c-4 12-4 26 2 36" stroke="#FFFFFF" stroke-width="6" stroke-linecap="round" opacity=".35" fill="none" />
            <path d="M86 72c2-10 6-18 12-22" stroke="#8A5426" stroke-width="5" stroke-linecap="round" fill="none" />
            <path d="M98 50c14-14 34-16 46-10-10 14-30 18-46 10Z" fill="#23613F" />
            <path d="M100 50c12-4 26-6 40-8" stroke="#173F2A" stroke-width="2" opacity=".5" fill="none" />
            @break
    @endswitch
</svg>
