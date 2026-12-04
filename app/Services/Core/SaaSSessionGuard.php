<?php
namespace App\Services\Core;

use Illuminate\Http\Request;

final class SaaSSessionGuard
{
    public function enforce(Request $request, array $claims, array $localKeys): void
    {
        if (config('saas_session.enabled', false) !== true) return;
        $ctx = $claims['ctx'] ?? null;
        $id = is_array($ctx) ? ($ctx['sesion_acceso_id'] ?? null) : null;
        $fp = is_array($ctx) ? ($ctx['autorizacion_huella'] ?? null) : null;
        $user = $claims['sub'] ?? null;
        $entity = $claims['entidad_id'] ?? null;
        $system = $claims['sistema_id'] ?? null;
        $result = SaaSSessionClient::REVOKED;
        if (is_int($id) && is_int($user) && is_int($entity) && is_int($system) && is_string($fp)) {
            $result = app(SaaSSessionClient::class)->check($id, $user, $entity, $system, $fp);
        }
        if ($result === SaaSSessionClient::VALID) return;
        if ($result === SaaSSessionClient::REVOKED) {
            $request->session()->forget($localKeys);
            abort(403, 'Autorizacion CORE no vigente. Regrese al portal CORE.', ['Cache-Control'=>'no-store, private']);
        }
        abort(503, 'No se pudo verificar la autorizacion CORE.', ['Cache-Control'=>'no-store, private']);
    }
}
