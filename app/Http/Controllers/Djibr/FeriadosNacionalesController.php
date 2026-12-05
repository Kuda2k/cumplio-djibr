<?php

namespace App\Http\Controllers\Djibr;

use App\Http\Controllers\Controller;
use App\Models\Feriado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Feriados nacionales: origen central del calendario DJIBR, compartido por TODAS las entidades.
 *
 * REGLAS:
 * 1) Sólo se manipulan filas djibr_feriados.entidad_id IS NULL. Nunca se acepta entidad_id del cliente.
 * 2) Sólo se permite tipo Nacional en este módulo; feriados adicionales pertenecen a cada entidad.
 * 3) La unicidad por fecha ya existe en PostgreSQL (índice parcial global).
 * 4) No se vincula a un modelo operativo: se selecciona por el AÑO CALENDARIO DE CADA FECHA.
 * 5) Un vencimiento interanual consulta los calendarios de ambos años sin reiniciar los 15 días hábiles.
 * 6) El middleware AdminDjibrAccess exige una sesión administrativa SSO válida antes de cualquier acción.
 * 7) CSV y Excel son transaccionales: ninguna fila se escribe si alguna fecha o motivo es inválido.
 * 8) Los calendarios anuales se almacenan por separado, sin duplicar feriados; 0 es válido.
 * 9) No se modifica el cálculo de reportes en esta versión; sólo administra datos base.
 */
final class FeriadosNacionalesController extends Controller
{
    private const ANIO_MIN = 2000;
    private const ANIO_MAX = 2100;

    /**
     * Listado central: combina calendarios creados (incluidos los que tienen 0 fechas)
     * con años históricos que ya tenían feriados nacionales antes de V4.
     * Nunca incluye feriados particulares de otra entidad.
     */
    public function index(): View
    {
        $porAnio = [];
        foreach (DB::table('djibr_calendarios_nacionales')->pluck('anio') as $anio) {
            $porAnio[(int) $anio] = 0;
        }
        $totales = $this->nacionales()
            ->selectRaw('EXTRACT(YEAR FROM fecha)::integer AS anio, COUNT(*) AS total')
            ->groupByRaw('EXTRACT(YEAR FROM fecha)')->get();
        foreach ($totales as $registro) {
            $porAnio[(int) $registro->anio] = (int) $registro->total;
        }
        // Orden cronológico ascendente: 2019, 2020, ... hasta el año más reciente.
        ksort($porAnio, SORT_NUMERIC);
        $anios = collect($porAnio)->map(fn ($total, $anio) => (object) [
            'anio' => (int) $anio,
            'total' => (int) $total,
        ])->values();

        return view('djibr.feriados-nacionales.index', $this->datosVista() + [
            'anios' => $anios,
            'aniosExistentes' => $anios->pluck('anio')->all(),
        ]);
    }

    /** Compatibilidad con enlaces antiguos: no abrir otra pantalla intermedia. */
    public function crear(): RedirectResponse
    {
        return redirect()->route('djibr.feriados-nacionales.index');
    }

    /**
     * Alta explícita del año desde el modal, sin crear feriados ficticios.
     * Un año puede existir con 0 feriados; anio es único por restricción de BD.
     */
    public function crearAnio(Request $request): RedirectResponse
    {
        $datos = $request->validate(['anio' => ['required', 'integer', 'between:2019,2035']]);
        $anio = (int) $datos['anio'];
        if (DB::table('djibr_calendarios_nacionales')->where('anio', $anio)->exists()
            || $this->nacionales()->whereYear('fecha', $anio)->exists()) {
            throw ValidationException::withMessages(['anio' => 'El calendario de '.$anio.' ya existe.']);
        }
        DB::table('djibr_calendarios_nacionales')->insert([
            'anio' => $anio, 'creado_por' => $this->actor($request),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Log::info('DJIBR_ADMIN_CALENDARIO_NACIONAL_CREADO', [
            'anio' => $anio, 'usuario_id' => $this->actor($request),
        ]);
        return redirect()->route('djibr.feriados-nacionales.index')
            ->with('ok', 'Calendario nacional '.$anio.' creado. Puedes editarlo y añadir feriados.');
    }

    /** Se conserva el año después de eliminar su último feriado. */
    private function exigirAnioExistente(int $anio): void
    {
        abort_unless(DB::table('djibr_calendarios_nacionales')->where('anio', $anio)->exists()
            || $this->nacionales()->whereYear('fecha', $anio)->exists(), 404);
    }

    /** Editor anual: no realiza escrituras por una solicitud GET. */
    public function anio(int $anio): View
    {
        $this->validarAnio($anio);
        $this->exigirAnioExistente($anio);
        $feriados = $this->nacionales()->whereYear('fecha', $anio)->orderBy('fecha')->get();
        return view('djibr.feriados-nacionales.anio', $this->datosVista() + compact('anio', 'feriados'));
    }

    /**
     * Guardar año. Inserta solamente feriados nuevos; nunca borra/sobrescribe existentes.
     * Todas las filas se validan ANTES de escribir y se insertan en una transacción.
     * Un año se registra en djibr_calendarios_nacionales, aunque tenga 0 fechas.
     */
    public function guardarAnio(Request $request, int $anio): RedirectResponse
    {
        $this->validarAnio($anio);
        $this->exigirAnioExistente($anio);
        $datos = $request->validate([
            'fechas' => ['required', 'array', 'min:1', 'max:30'],
            'fechas.*' => ['nullable', 'date_format:d/m/Y'],
            'motivos' => ['required', 'array', 'min:1', 'max:30'],
            'motivos.*' => ['nullable', 'string', 'max:200'],
        ]);
        $fechas = $datos['fechas'];
        $motivos = $datos['motivos'];
        if (array_keys($fechas) !== array_keys($motivos)) {
            throw ValidationException::withMessages(['fechas' => 'Las filas de fecha y motivo no coinciden.']);
        }
        $nuevos = [];
        foreach ($fechas as $i => $valor) {
            $fecha = trim((string) $valor);
            $motivo = trim((string) ($motivos[$i] ?? ''));
            if ($fecha === '' && $motivo === '') continue;
            if ($fecha === '' || $motivo === '') {
                throw ValidationException::withMessages(['fechas' => 'Fila '.($i+1).': complete fecha y motivo.']);
            }
            $fecha = $this->fechaValida($fecha);
            if ((int) substr($fecha, 0, 4) !== $anio) {
                throw ValidationException::withMessages(['fechas' => 'Fila '.($i+1).': fecha fuera del año '.$anio.'.']);
            }
            if (isset($nuevos[$fecha])) {
                throw ValidationException::withMessages(['fechas' => 'Fecha duplicada dentro del formulario: '.$fecha]);
            }
            $nuevos[$fecha] = $motivo;
        }
        if (!$nuevos) {
            // Permite volver sin escribir, pero no inventa un año vacío en la BD.
            return redirect()->route('djibr.feriados-nacionales.index')
                ->with('ok', 'No se registraron fechas nuevas.');
        }
        DB::transaction(function () use ($nuevos, $request) {
            $existentes = $this->nacionales()->whereIn('fecha', array_keys($nuevos))
                ->get(['fecha'])->map(fn ($f) => $f->fecha->toDateString())->all();
            if ($existentes) {
                throw ValidationException::withMessages(['fechas' =>
                    'Las fechas siguientes ya están registradas: '.implode(', ', $existentes)]);
            }
            foreach ($nuevos as $fecha => $motivo) {
                $id = DB::table('djibr_feriados')->insertGetId([
                    'entidad_id' => null, 'fecha' => $fecha, 'tipo' => 'Nacional', 'motivo' => $motivo,
                    'creado_por' => $this->actor($request), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->auditar($request, 'CREADO', $id, $fecha);
            }
        });
        return redirect()->route('djibr.feriados-nacionales.index')
            ->with('ok', count($nuevos).' feriados nacionales guardados para '.$anio.'.');
    }

    private function validarAnio(int $anio): void
    {
        abort_unless($anio >= self::ANIO_MIN && $anio <= self::ANIO_MAX, 422, 'Año inválido.');
    }

    private function datosVista(): array
    {
        return [
            'systemName' => 'Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemDisplayName' => 'Gestión Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemHeroTitle' => 'Gestión de Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemSubtitle' => 'Gestión, seguimiento y monitoreo',
            'systemVersion' => config('djibr.version'),
            'coreUrl' => config('djibr.core.portal_url'),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date_format:d/m/Y'],
            'motivo' => ['required', 'string', 'max:200'],
        ]);
        $fecha = $this->fechaValida($datos['fecha']);
        $motivo = trim($datos['motivo']);
        if ($motivo === '') throw ValidationException::withMessages(['motivo' => 'El motivo es obligatorio.']);
        $anio = (int) substr($fecha, 0, 4);
        $this->exigirAnioExistente($anio);
        // La pantalla anual no puede registrar accidentalmente fechas de otro año.
        $anioFormulario = $request->input('anio');
        if ($anioFormulario !== null && (int) $anioFormulario !== $anio) {
            throw ValidationException::withMessages(['fecha' => 'La fecha no corresponde al año seleccionado.']);
        }
        if ($this->nacionales()->where('fecha', $fecha)->exists()) {
            throw ValidationException::withMessages(['fecha' => 'Ya existe un feriado nacional en esa fecha.']);
        }
        $id = DB::table('djibr_feriados')->insertGetId([
            'entidad_id' => null, 'fecha' => $fecha, 'tipo' => 'Nacional', 'motivo' => $motivo,
            'creado_por' => $this->actor($request), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->auditar($request, 'CREADO', $id, $fecha);
        return $this->volver((int) substr($fecha, 0, 4))->with('ok', 'Feriado nacional registrado.');
    }

    public function update(Request $request, int $feriado): RedirectResponse
    {
        $actual = $this->nacionales()->findOrFail($feriado);
        $datos = $request->validate([
            'fecha' => ['required', 'date_format:d/m/Y'],
            'motivo' => ['required', 'string', 'max:200'],
        ]);
        $fecha = $this->fechaValida($datos['fecha']);
        $motivo = trim($datos['motivo']);
        if ((int) substr($fecha, 0, 4) !== (int) $actual->fecha->format('Y')) {
            throw ValidationException::withMessages(['fecha' => 'La fecha editada debe pertenecer al mismo año.']);
        }
        if ($motivo === '') throw ValidationException::withMessages(['motivo' => 'El motivo es obligatorio.']);
        if ($this->nacionales()->where('fecha', $fecha)->where('id', '<>', $feriado)->exists()) {
            throw ValidationException::withMessages(['fecha' => 'Ya existe un feriado nacional en esa fecha.']);
        }
        $this->nacionales()->where('id', $feriado)->update([
            'fecha' => $fecha, 'motivo' => $motivo, 'tipo' => 'Nacional', 'updated_at' => now(),
        ]);
        $this->auditar($request, 'EDITADO', $feriado, $fecha);
        return $this->volver((int) substr($fecha, 0, 4))->with('ok', 'Feriado nacional actualizado.');
    }

    public function destroy(Request $request, int $feriado): RedirectResponse
    {
        $actual = $this->nacionales()->findOrFail($feriado);
        $fecha = $actual->fecha->toDateString();
        $this->nacionales()->where('id', $feriado)->delete();
        $this->auditar($request, 'ELIMINADO', $feriado, $fecha);
        return $this->volver((int) substr($fecha, 0, 4))->with('ok', 'Feriado nacional eliminado.');
    }

    /** Importación transaccional CSV o Excel (.xlsx); la fecha visible siempre es DD/MM/AAAA. */
    public function import(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:2048'],
            'anio' => ['required', 'integer', 'between:2019,2035'],
        ]);
        $anio = (int) $datos['anio'];
        $this->exigirAnioExistente($anio);
        $archivo = $request->file('archivo');
        $extension = strtolower($archivo->getClientOriginalExtension());
        if ($extension === 'xlsx') {
            $filasOrigen = $this->leerExcel($archivo->getRealPath());
        } elseif (in_array($extension, ['csv', 'txt'], true)) {
            $filasOrigen = $this->leerCsv($archivo->getRealPath());
        } else {
            throw ValidationException::withMessages(['archivo' => 'Solo se admiten archivos .xlsx o .csv.']);
        }
        $filas = [];
        foreach ($filasOrigen as $numero => $campos) {
            [$fechaEntrada, $motivo] = $campos;
            $fecha = $this->fechaValida(trim($fechaEntrada));
            if ((int) substr($fecha, 0, 4) !== $anio) {
                throw ValidationException::withMessages(['archivo' => 'Fila '.$numero.': la fecha no corresponde al año '.$anio.'.']);
            }
            $motivo = trim($motivo);
            if ($motivo === '' || mb_strlen($motivo) > 200) {
                throw ValidationException::withMessages(['archivo' => 'Fila '.$numero.': descripción obligatoria, máximo 200 caracteres.']);
            }
            if (array_key_exists($fecha, $filas)) {
                throw ValidationException::withMessages(['archivo' => 'Fecha duplicada en la plantilla: '.$fechaEntrada.'.']);
            }
            $filas[$fecha] = $motivo;
        }
        if (!$filas) {
            throw ValidationException::withMessages(['archivo' => 'El archivo no contiene feriados para importar.']);
        }
        // Validar antes de escribir; conservar la política de no sobrescribir fechas existentes.
        $existentes = []; $nuevos = [];
        DB::transaction(function () use ($filas, $request, $anio, &$existentes, &$nuevos) {
            $existentes = $this->nacionales()->whereIn('fecha', array_keys($filas))->get(['fecha'])
                ->map(fn ($f) => $f->fecha->toDateString())->all();
            $nuevos = array_diff_key($filas, array_flip($existentes));
            foreach ($nuevos as $fecha => $motivo) {
                $id = DB::table('djibr_feriados')->insertGetId([
                    'entidad_id' => null, 'fecha' => $fecha, 'tipo' => 'Nacional', 'motivo' => $motivo,
                    'creado_por' => $this->actor($request), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->auditar($request, 'IMPORTADO', $id, $fecha);
            }
        });
        return $this->volver($anio)->with('ok', count($nuevos).' feriados importados; '.count($existentes).' fechas existentes omitidas.');
    }

    /** El archivo mantiene encabezados Fecha y Descripción; se acepta Motivo por compatibilidad CSV. */
    private function validarEncabezados(array $encabezados): void
    {
        $normalizar = static function (string $valor): string {
            $valor = preg_replace('/^\xEF\xBB\xBF/', '', $valor);
            return mb_strtolower(trim($valor));
        };
        $campos = array_map($normalizar, $encabezados);
        if (count($campos) !== 2 || $campos[0] !== 'fecha'
            || !in_array($campos[1], ['descripción', 'descripcion', 'motivo'], true)) {
            throw ValidationException::withMessages(['archivo' => 'Encabezados esperados: Fecha y Descripción.']);
        }
    }

    /** @return array<int,array{0:string,1:string}> */
    private function leerCsv(string $ruta): array
    {
        $f = fopen($ruta, 'rb');
        if ($f === false) throw ValidationException::withMessages(['archivo' => 'No se pudo abrir el CSV.']);
        try {
            $primera = fgets($f);
            if ($primera === false) throw ValidationException::withMessages(['archivo' => 'Archivo vacío.']);
            $delimitador = substr_count($primera, ';') > substr_count($primera, ',') ? ';' : ',';
            rewind($f);
            $cabecera = fgetcsv($f, 0, $delimitador);
            if (!is_array($cabecera)) throw ValidationException::withMessages(['archivo' => 'CSV inválido.']);
            $this->validarEncabezados(array_map('strval', $cabecera));
            $filas = []; $numero = 1;
            while (($columnas = fgetcsv($f, 0, $delimitador)) !== false) {
                $numero++;
                if (count($columnas) === 1 && trim((string) $columnas[0]) === '') continue;
                if (count($filas) >= 300) throw ValidationException::withMessages(['archivo' => 'Máximo 300 fechas.']);
                if (count($columnas) !== 2) throw ValidationException::withMessages(['archivo' => 'Fila '.$numero.': deben existir dos columnas.']);
                $filas[$numero] = [trim((string) $columnas[0]), trim((string) $columnas[1])];
            }
            return $filas;
        } finally { fclose($f); }
    }

    /**
     * Lectura acotada de la primera hoja de la plantilla .xlsx, sin librerías externas.
     * Admite fechas DD/MM/AAAA como texto y fechas numéricas nativas de Excel.
     * No evalúa fórmulas ni acepta contenido activo.
     * @return array<int,array{0:string,1:string}>
     */
    private function leerExcel(string $ruta): array
    {
        if (!class_exists(\ZipArchive::class) || !class_exists(\DOMDocument::class)) {
            throw ValidationException::withMessages(['archivo' => 'El servidor no tiene soporte ZIP/XML habilitado.']);
        }
        $zip = new \ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw ValidationException::withMessages(['archivo' => 'El archivo Excel está dañado.']);
        }
        try {
            $sheet = $this->leerXmlZip($zip, 'xl/worksheets/sheet1.xml', 2000000, true);
            $strings = $this->leerXmlZip($zip, 'xl/sharedStrings.xml', 1000000, false);
            $valores = [];
            if ($strings !== null) {
                $xpStrings = new \DOMXPath($strings);
                foreach ($xpStrings->query('/*[local-name()="sst"]/*[local-name()="si"]') as $si) {
                    $texto = '';
                    foreach ($xpStrings->query('.//*[local-name()="t"]', $si) as $t) $texto .= $t->textContent;
                    $valores[] = $texto;
                }
            }
            $xp = new \DOMXPath($sheet);
            $filas = []; $cabecera = null;
            foreach ($xp->query('/*[local-name()="worksheet"]/*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
                $numero = (int) $row->getAttribute('r');
                if ($numero < 1 || $numero > 301) {
                    throw ValidationException::withMessages(['archivo' => 'La plantilla admite encabezados y máximo 300 filas.']);
                }
                $celdas = ['', ''];
                foreach ($xp->query('./*[local-name()="c"]', $row) as $cell) {
                    $ref = $cell->getAttribute('r');
                    if (!preg_match('/^([A-Z]+)[0-9]+$/', $ref, $m)) continue;
                    $indice = $m[1] === 'A' ? 0 : ($m[1] === 'B' ? 1 : -1);
                    if ($indice < 0) continue;
                    $tipo = $cell->getAttribute('t');
                    if ($xp->query('./*[local-name()="f"]', $cell)->length) {
                        throw ValidationException::withMessages(['archivo' => 'Fila '.$numero.': no se permiten fórmulas.']);
                    }
                    $v = $xp->query('./*[local-name()="v"]', $cell)->item(0);
                    $valor = $v ? $v->textContent : '';
                    if ($tipo === 's') {
                        $valor = $valores[(int) $valor] ?? '';
                    } elseif ($tipo === 'inlineStr') {
                        $valor = '';
                        foreach ($xp->query('.//*[local-name()="t"]', $cell) as $t) $valor .= $t->textContent;
                    } elseif ($indice === 0 && $numero > 1 && is_numeric($valor) && $valor !== '') {
                        $entero = (int) $valor;
                        if ($entero < 1 || (float) $valor !== (float) $entero) {
                            throw ValidationException::withMessages(['archivo' => 'Fila '.$numero.': fecha Excel inválida.']);
                        }
                        $valor = (new \DateTimeImmutable('1899-12-30'))->modify('+'.$entero.' days')->format('d/m/Y');
                    }
                    $celdas[$indice] = trim($valor);
                }
                if ($numero === 1) { $cabecera = $celdas; continue; }
                if ($celdas[0] === '' && $celdas[1] === '') continue;
                if (count($filas) >= 300) throw ValidationException::withMessages(['archivo' => 'Máximo 300 fechas.']);
                $filas[$numero] = $celdas;
            }
            if ($cabecera === null) throw ValidationException::withMessages(['archivo' => 'Falta la cabecera en la primera hoja.']);
            $this->validarEncabezados($cabecera);
            return $filas;
        } finally { $zip->close(); }
    }

    private function leerXmlZip(\ZipArchive $zip, string $nombre, int $limite, bool $obligatorio): ?\DOMDocument
    {
        $stat = $zip->statName($nombre);
        if ($stat === false) {
            if ($obligatorio) throw ValidationException::withMessages(['archivo' => 'Falta la primera hoja del Excel.']);
            return null;
        }
        if ($stat['size'] > $limite) {
            throw ValidationException::withMessages(['archivo' => 'La plantilla Excel supera los límites permitidos.']);
        }
        $xml = $zip->getFromName($nombre);
        if (!is_string($xml) || stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw ValidationException::withMessages(['archivo' => 'Contenido XML inválido en la plantilla.']);
        }
        $dom = new \DOMDocument();
        if (!@$dom->loadXML($xml, LIBXML_NONET)) {
            throw ValidationException::withMessages(['archivo' => 'Contenido Excel inválido.']);
        }
        return $dom;
    }

    private function nacionales(): \Illuminate\Database\Eloquent\Builder
    {
        return Feriado::withoutGlobalScopes()->whereNull('entidad_id');
    }

    /** Único formato humano admitido: DD/MM/AAAA. Internamente PostgreSQL conserva AAAA-MM-DD. */
    private function fechaValida(string $fecha): string
    {
        if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $fecha, $m)
            || !checkdate((int) $m[2], (int) $m[1], (int) $m[3])
            || (int) $m[3] < self::ANIO_MIN || (int) $m[3] > self::ANIO_MAX) {
            throw ValidationException::withMessages(['fecha' => 'Fecha inválida; utilice dd/mm/aaaa (ejemplo: 03/11/2026).']);
        }
        return $m[3].'-'.$m[2].'-'.$m[1];
    }

    private function actor(Request $request): ?int
    {
        $actor = (int) $request->session()->get('djibr.admin.usuario_id', 0);
        return $actor > 0 ? $actor : null;
    }

    private function auditar(Request $request, string $accion, int $id, string $fecha): void
    {
        Log::info('DJIBR_ADMIN_FERIADO_NACIONAL_'.$accion, [
            'usuario_id' => $this->actor($request), 'feriado_id' => $id, 'fecha' => $fecha,
        ]);
    }

    private function volver(int $anio): RedirectResponse
    {
        return redirect()->route('djibr.feriados-nacionales.anio', ['anio' => $anio]);
    }
}
