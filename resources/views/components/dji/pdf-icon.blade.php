@props(['valor', 'variante' => 'normal', 'tema' => 'inicio'])
<svg {{ $attributes->class(['dji-pdf', 'dji-pdf--'.$variante]) }} width="36" height="48" viewBox="0 0 36 48" aria-hidden="true">
    <rect class="dji-pdf__hoja" x="2.75" y="1.75" width="32.5" height="44.5" rx="4"/>
    <rect class="dji-pdf__doblez" x="26" y="4" width="7" height="7" rx="1.5"/>
    <rect class="dji-pdf__etiqueta" x="-2" y="6" width="26" height="12" rx="1"/>
    <rect class="dji-pdf__borde-etiqueta" x="-2" y="16" width="26" height="2"/>
    <rect class="dji-pdf__brillo" x="-2" y="6" width="26" height="4"/>
    <text class="dji-pdf__pdf" x="11" y="12.5" text-anchor="middle" dominant-baseline="central">PDF</text>
    <text class="dji-pdf__num dji-pdf__num--{{ $tema }}" x="19" y="33" text-anchor="middle" dominant-baseline="central">{{ $valor }}</text>
</svg>
