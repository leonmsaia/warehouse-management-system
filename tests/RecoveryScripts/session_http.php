<?php
// Two real HTTP clients against an isolated local server and disposable database.
if (getenv('DB_DATABASE') !== 'wms_isolated_test' || getenv('DB_HOST') !== '127.0.0.1') throw new RuntimeException('Isolated database required');
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
\Illuminate\Support\Facades\Artisan::call('migrate:fresh',['--force'=>true]);
(new \Database\Seeders\RolePermissionSeeder())->run();
$user=\App\Models\User::create(['name'=>'Prueba','email'=>'session-test@example.test','password'=>\Illuminate\Support\Facades\Hash::make('test-password')]);$user->assignRole('admin');
$env=getenv();$env['SESSION_DRIVER']='database';$env['APP_URL']='http://127.0.0.1:19010';$env['CACHE_STORE']='array';
$logs=tempnam(sys_get_temp_dir(),'wms-log-');$a=tempnam(sys_get_temp_dir(),'wms-a-');$b=tempnam(sys_get_temp_dir(),'wms-b-');
$process=proc_open(['php','artisan','serve','--host=127.0.0.1','--port=19010'],[0=>['file','/dev/null','r'],1=>['file',$logs,'a'],2=>['file',$logs,'a']],$pipes,base_path(),$env);
function req($jar,$path,$post=null) {
    $c=curl_init('http://127.0.0.1:19010'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$jar,CURLOPT_COOKIEJAR=>$jar,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>5]);
    if ($post!==null) {curl_setopt($c,CURLOPT_POST,true);curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query($post));}
    $body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);$redirect=curl_getinfo($c,CURLINFO_REDIRECT_URL);curl_close($c);return [$code,$body,$redirect];
}
function login($jar) {
    [$code,$body]=req($jar,'/login');if ($code!==200 || !preg_match('/name="_token"\s+value="([^"]+)"/',$body,$m)) throw new RuntimeException('Login page failed');
    [$code]=req($jar,'/login',['_token'=>$m[1],'email'=>'session-test@example.test','password'=>'test-password','remember'=>1]);if ($code!==302) throw new RuntimeException('Login rejected');
    [$code,$body]=req($jar,'/security');if ($code!==200 || !preg_match('/name="_token"\s+value="([^"]+)"/',$body,$m)) throw new RuntimeException('Authenticated security page failed');return $m[1];
}
try {
    $ready=false;for($i=0;$i<50;$i++){usleep(100000);[$code]=req($a,'/login');if($code===200){$ready=true;break;}}if(!$ready)throw new RuntimeException('Server did not start');
    $token=login($a);login($b);
    [$code]=req($a,'/security/logout-other-devices',['_token'=>$token,'password'=>'test-password']);if($code!==302)throw new RuntimeException('Revocation failed');
    [$current]=req($a,'/security');[$other,,$redirect]=req($b,'/security');
    if($current!==200 || $other!==302 || !str_contains($redirect,'/login')) throw new RuntimeException("Unexpected session outcome: current=$current other=$other");
    echo "Two independent sessions: current remains authenticated, other is rejected.\n";
} finally {
    proc_terminate($process);proc_close($process);unlink($a);unlink($b);unlink($logs);
}
