<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap/autoload.php';
use Warext\MinecraftWeb\Services\PermissionCatalog;
use Warext\MinecraftWeb\Services\PermissionPolicy;
use Warext\MinecraftWeb\Http\Request;
$root=dirname(__DIR__);$catalog=PermissionCatalog::all();$errors=[];
$layout=file_get_contents("$root/resources/views/layouts/admin.php");
foreach(explode("\n",$layout) as $line){
 if(!str_contains($line,"['label'=>")||str_contains($line,"'pro'=>true"))continue;
 if(!preg_match("~'permission'=>(\\[[^\\]]+\\]|'[^']+')~",$line,$m))continue;
 preg_match_all("~'([^']+)'~",$m[1],$keys);
 foreach($keys[1] as $key)if(!isset($catalog[$key]))$errors[]="Unknown menu permission $key";
}
foreach(['GET','POST'] as $method){
 $keys=PermissionPolicy::required('minecraft.commands.manage',new Request($method,'/admin/minecraft/queue'));
 if($keys!==['minecraft.queue.process'])$errors[]="Queue permission $method";
}
foreach(glob("$root/themes/*/settings.schema.json") as $file){
 $schema=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
 $found=false;foreach($schema['groups'] as $group)if($group['key']==='copy')$found=count($group['settings'])>0;
 if(!$found)$errors[]="Missing copy settings $file";
}
if(!is_file("$root/routes/admin-media.php")||!is_file("$root/public/assets/admin-media-upload.js"))$errors[]='Missing media upload';
foreach($errors as $error)fwrite(STDERR,"$error\n");
echo 'Admin controls: '.count($errors)." failures\n";exit($errors?1:0);

