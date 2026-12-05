<?php
namespace App\Djibr\Reportes;
use App\Djibr\Core\CatalogoOyuoCore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Fuente única de OyUO: entidad + DNI + cargo normalizado. Solo lectura. */
final class OrganoCargoResolver
{
    private array $relaciones = [];
    private array $catalogos = [];
    public function __construct(private readonly CatalogoOyuoCore $core) {}

    /** @return array{organo:string,cargo:string} */
    public function resolver(?string $cargo, ?string $dni = null, ?int $entidadId = null): array
    {
        $cargo = trim((string) $cargo);
        $salida = ['organo' => '—', 'cargo' => '('.($cargo !== '' ? $cargo : '—').')'];
        $dni = trim((string) $dni);
        if (!$entidadId || $dni === '' || $cargo === '') return $salida;
        $this->cargar($entidadId);
        $clave = mb_strtolower(preg_replace('/\s+/u',' ',$cargo) ?? $cargo,'UTF-8');
        $oid = $this->relaciones[$entidadId][$dni.'|'.$clave] ?? null;
        if ($oid !== null && isset($this->catalogos[$entidadId][$oid])) {
            $salida['organo'] = $this->catalogos[$entidadId][$oid];
        }
        return $salida;
    }
    private function cargar(int $entidadId): void
    {
        if (array_key_exists($entidadId,$this->relaciones)) return;
        $this->relaciones[$entidadId] = [];
        $this->catalogos[$entidadId] = [];
        try {
            $items=DB::table('djibr_sujetos_oyuo')->where('entidad_id',$entidadId)
                ->whereNotNull('oyuo_core_id')->get(['dni','cargo_clave','oyuo_core_id']);
            if ($items->isEmpty()) return;
            foreach ($items as $item) {
                $this->relaciones[$entidadId][trim((string)$item->dni).'|'.$item->cargo_clave]=(int)$item->oyuo_core_id;
            }
            foreach ($this->core->obtener($entidadId) as $id => $row) {
                $this->catalogos[$entidadId][(int)$id]=(string)$row['nombre'];
            }
        } catch (\Throwable $e) {
            Log::warning('F42: consulta OyUO no disponible para reporte',[
                'entidad_id'=>$entidadId,'excepcion'=>get_class($e)]);
            $this->relaciones[$entidadId]=[];
            $this->catalogos[$entidadId]=[];
        }
    }
}
