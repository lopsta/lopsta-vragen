<?php
declare(strict_types=1);

$services=require dirname(__DIR__).'/backend/bootstrap.php';
$username=$argv[1]??'admin';$password=$argv[2]??(string)(getenv('SURVEY_ADMIN_PASSWORD')?:'');
if($password===''){fwrite(STDERR,"Usage: php scripts/init-admin.php <username> <password> oder SURVEY_ADMIN_PASSWORD setzen\n");exit(2);}if(strlen($password)<12){fwrite(STDERR,"Passwort muss mindestens 12 Zeichen haben.\n");exit(2);}
$services['writer']->write($services['paths']->adminFile(),['schemaVersion'=>'1.0','username'=>$username,'passwordHash'=>password_hash($password,PASSWORD_DEFAULT),'updatedAt'=>(new DateTimeImmutable('now'))->format(DATE_ATOM)]);
chmod($services['paths']->adminFile(),0660);echo "Adminaccount aktualisiert: {$username}\n";
