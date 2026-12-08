<?php

return [
    'modo_demo' => (bool) env('SIGPRO_MODO_DEMO', true),
    'dias_abandono' => (int) env('SIGPRO_DIAS_ABANDONO', 10),
];
