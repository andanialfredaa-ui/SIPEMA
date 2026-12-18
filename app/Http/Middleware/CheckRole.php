<?php
namespace App\Http\Middleware;
use Closure;
<<<<<<< HEAD
class CheckRole {public function handle($request, Closure $next, ...$roles){abort_unless($request->user() && $request->user()->status_akun==='aktif' && in_array($request->user()->role->nama,$roles),403);return $next($request);}}
=======
class CheckRole {
 public function handle($request,Closure $next,...$roles){
 $user=$request->user();
 abort_unless($user?->status_akun==='aktif' && in_array($user->role?->nama,$roles,true),403);
 return $next($request);
 }
}
>>>>>>> origin/main
