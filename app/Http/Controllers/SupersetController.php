<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SupersetController extends Controller
{
    public function guestToken()
    {
        try {

            $supersetUrl = env('SUPERSET_URL');
            $username = env('SUPERSET_USERNAME');
            $password = env('SUPERSET_PASSWORD');

            // 1. Iniciar sesión en Superset
            $login = Http::post(
                $supersetUrl . '/api/v1/security/login',
                [
                    'username' => $username,
                    'password' => $password,
                    'provider' => 'db',
                    'refresh' => false
                ]
            );

            if (!$login->successful()) {
                return response()->json([
                    'error' => 'No se pudo iniciar sesión en Superset',
                    'details' => $login->json()
                ], 500);
            }

            $accessToken = $login->json('access_token');

            // 2. Generar Guest Token
            $response = Http::withToken($accessToken)
                ->post(
                    $supersetUrl . '/api/v1/security/guest_token/',
                    [
                        'user' => [
                            'username' => 'usuario_embebido',
                            'first_name' => 'Usuario',
                            'last_name' => 'Dashboard'
                        ],

                        'resources' => [
                            [
                                'type' => 'dashboard',
                                'id' => '1416d46d-1413-45e4-8f3d-3ef56b4fb602'
                            ]
                        ],

                        'rls' => []
                    ]
                );

            if (!$response->successful()) {
                return response()->json([
                    'error' => 'No se pudo generar el Guest Token',
                    'details' => $response->json()
                ], 500);
            }

            // 3. Enviar token a React
            return response()->json([
                'token' => $response->json('token')
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'error' => $e->getMessage()
            ], 500);

        }
    }
}
