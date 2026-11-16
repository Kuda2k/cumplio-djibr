@props(['boton', 'testid', 'tema'])
@php
    // Monitoreo conserva sus tres vistas previas. Correctivo Inicio, Periódica y Cese usan el mismo flujo visual,
    // pero conserva su controlador, consulta, datos y PDF independientes.
    $enlace = $boton->href;
    $esMonitoreo = false;
    $esIsci = false;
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
    if ($enlace && preg_match('~/reportes/([0-9]{4})/periodica-preventivo\.pdf(?=\?|$)~', $enlace)) {
        $enlace = preg_replace('~(/reportes/[0-9]{4}/periodica-preventivo)\.pdf(?=\?|$)~', '$1/vista', $enlace);
        // No heredar el viejo ?mes= que aplicaba un solo filtro del panel.
        $enlace = preg_replace('/\?mes=[0-9]{1,2}$/', '', $enlace);
        $esPreventivo = true;
    }
    if ($enlace && preg_match('~/reportes/([0-9]{4})/(inicio|periodica|cese)-correctivo\.pdf(?=\?|$)~', $enlace, $coincidenciasCorrectivo)) {
        $enlace = preg_replace('~(/reportes/[0-9]{4}/(?:inicio|periodica|cese)-correctivo)\.pdf(?=\?|$)~', '$1/vista', $enlace);
        $oportunidadCorrectivo = $coincidenciasCorrectivo[2];
    }
@endphp
@if ($enlace)
    <a class="dji-btn dji-btn--{{ $boton->posicion }}" href="{{ $enlace }}" @if($esMonitoreo) data-dji-monitoreo-preview="{{ $oportunidadMonitoreo }}" data-dji-monitoreo-anio="{{ $anioMonitoreo }}" @elseif($oportunidadCorrectivo !== null) data-dji-correctivo-preview="{{ $oportunidadCorrectivo }}" @elseif($esIsci) data-dji-isci-preview="inicio" @elseif($esPreventivo) data-dji-preventivo-preview="periodica" @else target="_blank" rel="noopener" @endif>
@else
    <span class="dji-btn dji-btn--{{ $boton->posicion }} dji-btn--deshabilitado">
@endif
    <x-dji.pdf-icon :valor="$boton->valor" :variante="$boton->variante" :tema="$tema" :data-testid="$testid"/>
    <span class="dji-btn__rotulo dji-btn__rotulo--{{ $boton->variante }}">{{ $boton->rotulo }}</span>
@if ($enlace)
    </a>
@else
    </span>
@endif
