<?php

use OpenApi\Attributes as OA;

final class AuthPaths
{
    #[OA\Post(
        path: '/auth/register',
        summary: 'Register a new client account',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['full_name', 'email', 'username', 'password'],
                properties: [
                    new OA\Property(property: 'full_name', type: 'string', example: 'Alex Morgan'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'alex@example.com'),
                    new OA\Property(property: 'username', type: 'string', example: 'alexmorgan'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Secret123!'),
                    new OA\Property(property: 'password_confirm', type: 'string', format: 'password', example: 'Secret123!'),
                    new OA\Property(property: 'phone', type: 'string', nullable: true, example: '+38761000000')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Account created and JWT issued (default account_type: client)',
                content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')
            ),
            new OA\Response(response: 400, description: 'Validation error')
        ]
    )]
    public function register(): void
    {
    }

    #[OA\Post(
        path: '/auth/login',
        summary: 'Log in with email and password',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'alex@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Secret123!')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Authenticated user and JWT token',
                content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')
            ),
            new OA\Response(response: 401, description: 'Invalid email or password')
        ]
    )]
    public function login(): void
    {
    }

    #[OA\Get(
        path: '/auth/profile',
        summary: 'Get the authenticated user profile',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Current user profile',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(response: 401, description: 'Unauthorized')
        ]
    )]
    public function getProfile(): void
    {
    }

    #[OA\Put(
        path: '/auth/profile',
        summary: 'Update full name or phone for the authenticated user',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'full_name', type: 'string', example: 'Alex Morgan'),
                    new OA\Property(property: 'phone', type: 'string', nullable: true, example: '+38761111111')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Updated user profile',
                content: new OA\JsonContent(ref: '#/components/schemas/User')
            ),
            new OA\Response(response: 400, description: 'Validation error'),
            new OA\Response(response: 401, description: 'Unauthorized')
        ]
    )]
    public function updateProfile(): void
    {
    }
}