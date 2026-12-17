<?php
namespace App\Http\Middleware;
use Closure;
class CheckRole {
 public function handle($request,Closure $next,...$roles){
 $user=$request->user();
 abort_unless($user?->status_akun==='aktif' && in_array($user->role?->nama,$roles,true),403);
 return $next($request);
 }
}
