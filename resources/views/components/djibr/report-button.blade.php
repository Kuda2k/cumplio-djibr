@props(['boton', 'testid', 'tema'])
@php
    // Monitoreo conserva sus tres vistas previas. Correctivo Inicio, Periódica y Cese usan el mismo flujo visual,
    // pero conserva su controlador, consulta, datos y PDF independientes.
    $enlace = $boton->href;
    $esMonitoreo = false;
    $esIsci = false;
    $esSeguimiento = false;
    $esPreventivo = false;
    $oportunidadCorrectivo = null;
    $oportunidadMonitoreo = null;
    $anioMonitoreo = null;
    if ($enlace && preg_match('~/reportes/([0-9]{4})/(inicio|periodica|cese)-monitoreo\.pdf(?=\?|$)~', $enlace, $coincidencias)) {
        $enlace = preg_replace('~(/reportes/[0-9]{4}/(?:inicio|periodica|cese)-monitoreo)\.pdf(?=\?|$)~', '$1/vista', $enlace);
        $anioMonitoreo = (int) $coincidencias[1];
        $esMonitoreo = true;
        $oportunidadMonitoreo = $coincidencias[2];
    }
    if ($enlace && preg_match('~/reportes/([0-9]{4})/inicio-isci\.pdf(?=\?|$)~', $enlace)) {
        $enlace = preg_replace('~(/reportes/[0-9]{4}/inicio-isci)\.pdf(?=\?|$)~', '$1/vista', $enlace);
        $esIsci = true;
    }
    if ($enlace && preg_match('~/reportes/([0-9]{4})/(periodica|inicio|cese)-preventivo\.pdf(?=\?|$)~', $enlace, $matchPreventivo)) {
        $enlace = preg_replace('~(/reportes/[0-9]{4}/(?:periodica|inicio|cese)-preventivo)\.pdf(?=\?|$)~', '$1/vista', $enlace);
        // No heredar el viejo ?mes= que aplicaba un solo filtro del panel.
        $enlace = preg_replace('/\?mes=[0-9]{1,2}$/', '', $enlace);
        $esPreventivo = $matchPreventivo[2];
    }
    if ($enlace && preg_match('~/reportes/([0-9]{4})/(periodica|cese)-seguimiento\.pdf(?=\?|$)~', $enlace, $matchSeguimiento)) {
        $enlace = preg_replace('~(/reportes/[0-9]{4}/(?:periodica|cese)-seguimiento)\.pdf(?=\?|$)~', '$1/vista', $enlace);
        $esSeguimiento = $matchSeguimiento[2];
    }
    if ($enlace && preg_match('~/reportes/([0-9]{4})/(inicio|periodica|cese)-correctivo\.pdf(?=\?|$)~', $enlace, $coincidenciasCorrectivo)) {
        $enlace = preg_replace('~(/reportes/[0-9]{4}/(?:inicio|periodica|cese)-correctivo)\.pdf(?=\?|$)~', '$1/vista', $enlace);
        $oportunidadCorrectivo = $coincidenciasCorrectivo[2];
    }
@endphp
@if ($enlace)
    <a class="djibr-btn djibr-btn--{{ $boton->posicion }}" href="{{ $enlace }}" @if($esMonitoreo) data-djibr-monitoreo-preview="{{ $oportunidadMonitoreo }}" data-djibr-monitoreo-anio="{{ $anioMonitoreo }}" @elseif($oportunidadCorrectivo !== null) data-djibr-correctivo-preview="{{ $oportunidadCorrectivo }}" @elseif($esIsci) data-djibr-isci-preview="inicio" @elseif($esSeguimiento) data-djibr-seguimiento-preview="{{ $esSeguimiento }}" @elseif($esPreventivo) data-djibr-preventivo-preview="{{ $esPreventivo }}" @else target="_blank" rel="noopener" @endif>
@else
    <span class="djibr-btn djibr-btn--{{ $boton->posicion }} djibr-btn--deshabilitado">
@endif
    <x-djibr.pdf-icon :valor="($esIsci || $esSeguimiento) ? 'ISCI' : $boton->valor" :variante="$boton->variante" :tema="$tema" :data-testid="$testid"/>
    <span class="djibr-btn__rotulo djibr-btn__rotulo--{{ $boton->variante }}">{{ $boton->rotulo }}</span>
@if ($enlace)
    </a>
@else
    </span>
@endif
