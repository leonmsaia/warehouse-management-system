<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ApiIdempotency
{
    public function handle(Request $request, Closure $next)
    {
        if (in_array($request->method(), ['GET','HEAD','OPTIONS'], true)) return $next($request);
        $key = $request->header('Idempotency-Key');
        if (!is_string($key) || !preg_match('/^[A-Za-z0-9._:-]{8,128}$/D', $key)) return response()->json(['message'=>'Se requiere Idempotency-Key (8 a 128 caracteres).'], 400);
        $permissions=$request->user()->getAllPermissions()->pluck('name')->sort()->values()->all();
        $abilities=$request->user()->currentAccessToken()->abilities; sort($abilities);
        $fingerprint=hash('sha256', $request->method().'\n'.$request->getRequestUri().'\n'.$request->getContent().'\n'.json_encode([$permissions,$abilities]));
        return DB::transaction(function () use ($request,$next,$key,$fingerprint) {
            $base=['user_id'=>$request->user()->id,'token_id'=>$request->user()->currentAccessToken()->id,'key'=>$key];
            DB::table('api_idempotency_keys')->insertOrIgnore($base+['fingerprint'=>$fingerprint,'created_at'=>now(),'updated_at'=>now()]);
            $row=DB::table('api_idempotency_keys')->where($base)->lockForUpdate()->first();
            if (!hash_equals($row->fingerprint,$fingerprint)) return response()->json(['message'=>'Idempotency-Key ya usada para otra solicitud.'],409);
            if ($row->status !== null) return response($row->response, $row->status, ['Content-Type'=>'application/json','Idempotency-Replayed'=>'true']);
            $response=$next($request);
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                DB::table('api_idempotency_keys')->where('id',$row->id)->update(['status'=>$response->getStatusCode(),'response'=>$response->getContent(),'updated_at'=>now()]);
            } else DB::table('api_idempotency_keys')->where('id',$row->id)->delete();
            return $response;
        });
    }
}
