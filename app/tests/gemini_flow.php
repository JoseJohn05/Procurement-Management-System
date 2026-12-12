<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/autoload.php';

use App\Core\App;
use App\Services\EvaluationService;

App::boot(require dirname(__DIR__) . '/config/config.php');

$result = [
    'total' => 78.5,
    'scores' => [
        ['criterion'=>'right_quality','name'=>'Right Quality','raw'=>92,'normalised'=>92,'weight'=>25,'weighted'=>23.0],
        ['criterion'=>'right_price','name'=>'Right Price','raw'=>88,'normalised'=>88,'weight'=>25,'weighted'=>22.0],
        ['criterion'=>'right_place','name'=>'Right Place','raw'=>70,'normalised'=>70,'weight'=>10,'weighted'=>7.0],
        ['criterion'=>'right_time','name'=>'Right Time','raw'=>85,'normalised'=>85,'weight'=>20,'weighted'=>17.0],
        ['criterion'=>'right_product','name'=>'Right Product','raw'=>90,'normalised'=>90,'weight'=>10,'weighted'=>9.0],
        ['criterion'=>'compliance','name'=>'Compliance','raw'=>100,'normalised'=>100,'weight'=>10,'weighted'=>10.0],
    ],
];

$text = EvaluationService::rationale($result);
$template = str_contains($text, 'Weighted 5 Rs score:');
echo 'result=' . ($template ? 'TEMPLATE FALLBACK' : 'GEMINI RESPONSE') . PHP_EOL;
echo 'rationale=' . $text . PHP_EOL;
