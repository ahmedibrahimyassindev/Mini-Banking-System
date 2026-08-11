<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Mini Banking System API',
    description: 'Backend API for authentication, bank accounts, deposits, withdrawals, transfers, transactions, and beneficiaries.'
)]
#[OA\Server(url: 'http://localhost:8000/api/v1', description: 'Local Docker API')]
#[OA\SecurityScheme(securityScheme: 'sanctum', type: 'http', scheme: 'bearer', bearerFormat: 'Token')]
#[OA\Schema(
    schema: 'RegisterRequest',
    required: ['name', 'email', 'password'],
    properties: [
        new OA\Property(property: 'name', type: 'string', example: 'Ahmed Ali'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ahmed@example.com'),
        new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
        new OA\Property(property: 'role', type: 'string', enum: ['admin', 'customer'], example: 'customer'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'LoginRequest',
    required: ['email', 'password'],
    properties: [
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ahmed@example.com'),
        new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'CreateAccountRequest',
    required: ['account_type'],
    properties: [
        new OA\Property(property: 'account_type', type: 'string', enum: ['CHECKING', 'SAVINGS'], example: 'CHECKING'),
        new OA\Property(property: 'currency', type: 'string', example: 'EGP'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'MoneyRequest',
    required: ['amount', 'currency'],
    properties: [
        new OA\Property(property: 'amount', type: 'number', format: 'float', example: 1000),
        new OA\Property(property: 'currency', type: 'string', example: 'EGP'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'TransferRequest',
    required: ['from_account', 'to_account', 'amount', 'currency'],
    properties: [
        new OA\Property(property: 'from_account', type: 'string', example: 'ACC-10000001'),
        new OA\Property(property: 'to_account', type: 'string', example: 'ACC-10000002'),
        new OA\Property(property: 'amount', type: 'number', format: 'float', example: 1000),
        new OA\Property(property: 'currency', type: 'string', example: 'EGP'),
    ],
    type: 'object'
)]
#[OA\Schema(
    schema: 'BeneficiaryRequest',
    required: ['account_number', 'beneficiary_account_number'],
    properties: [
        new OA\Property(property: 'account_number', type: 'string', example: 'ACC-10000001'),
        new OA\Property(property: 'beneficiary_account_number', type: 'string', example: 'ACC-10000002'),
        new OA\Property(property: 'nickname', type: 'string', example: 'Mohamed'),
    ],
    type: 'object'
)]
#[OA\Post(
    path: '/register',
    tags: ['Authentication'],
    summary: 'Register a user and return a Sanctum token',
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RegisterRequest')),
    responses: [
        new OA\Response(response: 201, description: 'Registered'),
        new OA\Response(response: 422, description: 'Validation error'),
    ]
)]
#[OA\Post(
    path: '/login',
    tags: ['Authentication'],
    summary: 'Login and return a Sanctum token',
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/LoginRequest')),
    responses: [
        new OA\Response(response: 200, description: 'Logged in'),
        new OA\Response(response: 422, description: 'Invalid credentials'),
    ]
)]
#[OA\Get(
    path: '/profile',
    tags: ['Authentication'],
    summary: 'Get the authenticated user profile',
    security: [['sanctum' => []]],
    responses: [new OA\Response(response: 200, description: 'Profile')]
)]
#[OA\Post(
    path: '/logout',
    tags: ['Authentication'],
    summary: 'Revoke the current token',
    security: [['sanctum' => []]],
    responses: [new OA\Response(response: 200, description: 'Logged out')]
)]
#[OA\Get(
    path: '/accounts',
    tags: ['Accounts'],
    summary: 'List authenticated user accounts',
    security: [['sanctum' => []]],
    responses: [new OA\Response(response: 200, description: 'Accounts')]
)]
#[OA\Post(
    path: '/accounts',
    tags: ['Accounts'],
    summary: 'Create a bank account',
    security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CreateAccountRequest')),
    responses: [new OA\Response(response: 201, description: 'Account created')]
)]
#[OA\Get(
    path: '/accounts/{id}',
    tags: ['Accounts'],
    summary: 'Show an account with ledger entries',
    security: [['sanctum' => []]],
    parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [new OA\Response(response: 200, description: 'Account')]
)]
#[OA\Post(
    path: '/accounts/{id}/deposit',
    tags: ['Money Movement'],
    summary: 'Deposit money into an account',
    security: [['sanctum' => []]],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'Idempotency-Key', in: 'header', required: false, schema: new OA\Schema(type: 'string')),
    ],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/MoneyRequest')),
    responses: [new OA\Response(response: 201, description: 'Deposit completed')]
)]
#[OA\Post(
    path: '/accounts/{id}/withdraw',
    tags: ['Money Movement'],
    summary: 'Withdraw money from an account',
    security: [['sanctum' => []]],
    parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        new OA\Parameter(name: 'Idempotency-Key', in: 'header', required: false, schema: new OA\Schema(type: 'string')),
    ],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/MoneyRequest')),
    responses: [
        new OA\Response(response: 201, description: 'Withdrawal completed'),
        new OA\Response(response: 422, description: 'Failed withdrawal'),
    ]
)]
#[OA\Post(
    path: '/transfers',
    tags: ['Money Movement'],
    summary: 'Transfer money between accounts',
    security: [['sanctum' => []]],
    parameters: [new OA\Parameter(name: 'Idempotency-Key', in: 'header', required: false, schema: new OA\Schema(type: 'string'))],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/TransferRequest')),
    responses: [
        new OA\Response(response: 201, description: 'Transfer completed'),
        new OA\Response(response: 422, description: 'Failed transfer'),
    ]
)]
#[OA\Get(
    path: '/transactions',
    tags: ['Transactions'],
    summary: 'List transactions with optional filters',
    security: [['sanctum' => []]],
    parameters: [
        new OA\Parameter(name: 'type', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'account', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'from', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        new OA\Parameter(name: 'to', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
    ],
    responses: [new OA\Response(response: 200, description: 'Transactions')]
)]
#[OA\Post(
    path: '/beneficiaries',
    tags: ['Beneficiaries'],
    summary: 'Add a beneficiary',
    security: [['sanctum' => []]],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/BeneficiaryRequest')),
    responses: [new OA\Response(response: 201, description: 'Beneficiary created')]
)]
class BankingApiDocumentation
{
}
