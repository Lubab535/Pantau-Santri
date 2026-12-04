<?php

namespace App\Docs;

use OpenApi\Attributes as OA;

#[OA\Info(title: 'Pantau Santri API', version: '1.0.0')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Personal Access Token',
)]
class OpenApi {}
