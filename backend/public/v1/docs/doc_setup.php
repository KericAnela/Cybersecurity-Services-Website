<?php

use OpenApi\Attributes as OA;

#[OA\OpenApi(
    info: new OA\Info(
        title: 'Cybersecurity Services API',
        version: '1.0.0',
        description: 'API documentation for the Cybersecurity Services backend',
        contact: new OA\Contact(
            email: 'support@cybersecurity.local',
            name: 'API Support'
        )
    ),
    servers: [
        new OA\Server(
            url: 'http://localhost:8000',
            description: 'Local Development Server'
        )
    ],
    security: [
        ['bearerAuth' => []]
    ]
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT'
)]
#[OA\Schema(
    schema: 'AuthResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
        new OA\Property(
            property: 'token',
            type: 'string',
            example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'
        )
    ]
)]
final class OpenApiSetup
{
}