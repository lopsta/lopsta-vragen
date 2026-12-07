<?php
declare(strict_types=1);

$root = str_replace('\\', '/', dirname(__DIR__));

return [
    'dataRoot' => $root . '/data',
    'baseUrl' => 'http://127.0.0.1:8080',
    'invitationPepper' => '3e59c34b2345931a986d20225888f276ae317189772636c65b69ca67dca58b3c',
    'journalKey' => '9b5a6d5bc295e9aad10adfe5a4685bfb384114580849cfdf29e0effe2d5b0e4d',
    'requireHttps' => false,
    'participantSessionTtl' => 14400,
];