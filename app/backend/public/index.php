<?php
declare(strict_types=1);

$services=require dirname(__DIR__).'/bootstrap.php';
$services['sessions']->start();
$services['responses']->recoverAnonymousTransactions();
(new Survey\Application($services['config'],$services['sessions'],$services['surveys'],$services['validator'],$services['participants'],$services['outbox'],$services['access'],$services['responses'],$services['reports'],$services['retention']))->run();
