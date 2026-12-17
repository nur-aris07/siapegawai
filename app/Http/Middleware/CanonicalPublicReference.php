<?php
namespace App\Http\Middleware;

use App\Support\PublicReference;
use Closure;
use Illuminate\Http\Request;

final class CanonicalPublicReference
{
    public function handle(Request $request, Closure $next)
    {
        $response=$next($request);
        if (!$request->attributes->get('_sg_legacy_read') || $response->getStatusCode()!==200 || $request->expectsJson()
            || !str_contains((string)$response->headers->get('Content-Type'),'text/html')) return $response;
        $route=$request->route();
        $query=$request->only(['filter','topic','status','practice_page','history_page','practice','page','q']);
        return PublicReference::redirect($route->getName(),$route->parameters()+$query)->header('Cache-Control','private, no-store');
    }
}
