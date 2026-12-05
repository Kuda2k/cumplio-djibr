<?php
namespace App\Http\Controllers;

use App\Djibr\Core\CatalogoOyuoCore;
use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Carga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use RuntimeException;

/** F41D: directorio por entidad; la asignación se valida en CORE antes de escribir. */
final class SujetosOyuoController extends Controller
{
    private function filtro(Request $request): array
    {
        $anio = filter_var($request->query('anio', now('America/Lima')->year), FILTER_VALIDATE_INT);
        abort_unless($anio !== false && $anio>=2020 && $anio<=2100,422);
        $buscar=trim((string)$request->query('buscar',''));
        abort_unless(mb_strlen($buscar)<=100,422);
        $estado=(string)$request->query('estado','todos');
        abort_unless(in_array($estado,['todos','pendientes','vinculados'],true),422);
        return [(int)$anio,$buscar,$estado];
    }

    public function index(Request $request, CatalogoOyuoCore $core, AniosHabilitadosResolver $periodos): View
    {
        $entidadId=CurrentEntidad::id();
        abort_unless(Schema::hasTable('djibr_sujetos_oyuo'),503);
        [$anio,$buscar,$estado]=$this->filtro($request);
        $anios=$periodos->paraEntidadDeSesion($entidadId);
        abort_unless(in_array($anio,$anios,true),403,'Año no habilitado para la entidad.');
        $base=DB::table('djibr_sujetos_oyuo')->where('entidad_id',$entidadId);
        $total=(clone $base)->count();
        $vinculados=(clone $base)->whereNotNull('oyuo_core_id')->count();
        if ($estado==='pendientes') $base->whereNull('oyuo_core_id');
        if ($estado==='vinculados') $base->whereNotNull('oyuo_core_id');
        if ($buscar!=='') {
            $literal=addcslashes($buscar,'\\%_');
            $base->where(fn($q)=>$q->where('nombre','ILIKE','%'.$literal.'%')
                ->orWhere('dni','ILIKE','%'.$literal.'%')->orWhere('cargo','ILIKE','%'.$literal.'%'));
        }
        $registros=$base->orderBy('nombre')->orderBy('dni')->orderBy('cargo_clave')->paginate(25)->withQueryString()->withPath(route('data.oyuo', [], false));
        $catalogo=[]; $errorCatalogo=null;
        try { $catalogo=$core->obtenerParaLectura($entidadId); }
        catch (\Throwable $e) { $errorCatalogo='Catálogo CORE no disponible. Las asignaciones están temporalmente bloqueadas.'; }
        // Gate adicional: sólo personas autorizadas a operar cargas pueden asignar unidades.
        $puedeAsignar=Gate::allows('create',Carga::class) && $errorCatalogo===null;
        rsort($anios);
        return view('data.oyuo',compact('anio','buscar','estado','registros','total','vinculados','catalogo','errorCatalogo','puedeAsignar','anios'));
    }

    public function asignar(Request $request, int $sujeto, CatalogoOyuoCore $core): RedirectResponse|JsonResponse
    {
        Gate::authorize('create',Carga::class);
        $entidadId=CurrentEntidad::id();
        $ctx=ContextoSesion::contexto();
        abort_unless($ctx && $ctx->usuarioId>0 && $ctx->entidadId===$entidadId,403);
        $data=$request->validate(['oyuo_core_id'=>['required','integer','min:1'], 'anio'=>['nullable','integer','between:2020,2100']]);
        $id=(int)$data['oyuo_core_id'];
        // Nunca guardar si CORE está inaccesible o devuelve un órgano de otra entidad.
        $catalogo=$core->obtener($entidadId);
        abort_unless(isset($catalogo[$id]),422,'La unidad seleccionada no pertenece al catálogo vigente de la entidad.');
        DB::transaction(function() use ($entidadId,$sujeto,$ctx,$id) {
            $fila=DB::table('djibr_sujetos_oyuo')->where('entidad_id',$entidadId)
                ->where('id',$sujeto)->lockForUpdate()->first();
            abort_unless($fila,404);
            $anterior=$fila->oyuo_core_id===null?null:(int)$fila->oyuo_core_id;
            if($anterior===$id) return;
            DB::table('djibr_sujetos_oyuo')->where('id',$sujeto)->where('entidad_id',$entidadId)
                ->update(['oyuo_core_id'=>$id,'updated_at'=>now()]);
            DB::table('djibr_sujetos_oyuo_historial')->insert([
                'sujeto_oyuo_id'=>$sujeto,'entidad_id'=>$entidadId,
                'oyuo_core_id_anterior'=>$anterior,'oyuo_core_id_nuevo'=>$id,
                'usuario_core_id'=>$ctx->usuarioId,'motivo'=>$anterior===null?'ASIGNACION':'REASIGNACION',
                'created_at'=>now(),
            ]);
        });
        // F71: JSON solo para solicitudes asíncronas; el POST tradicional sigue disponible.
        // Contar DESPUÉS del commit y del bloqueo: nunca devolver éxito anticipado.
        if ($request->expectsJson()) {
            $base=DB::table('djibr_sujetos_oyuo')->where('entidad_id',$entidadId);
            $total=(clone $base)->count();
            $vinculados=(clone $base)->whereNotNull('oyuo_core_id')->count();
            return response()->json([
                'ok'=>true,'sujeto_id'=>$sujeto,'oyuo_core_id'=>$id,
                'total'=>$total,'vinculados'=>$vinculados,'pendientes'=>$total-$vinculados,
                'mensaje'=>'Vinculación guardada correctamente.',
            ]);
        }
        $page=filter_var($request->query('page',1),FILTER_VALIDATE_INT);
        $page=$page!==false && $page>0 ? $page : 1;
        return redirect()->away(route('data.oyuo',[
            'anio'=>$data['anio']??now('America/Lima')->year,
            'buscar'=>$request->query('buscar'),'estado'=>$request->query('estado'),
            'page'=>$page,
        ],false).'#oyuo-sujeto-'.$sujeto)->with('oyuo_ok','Vinculación guardada correctamente.');
    }
}
