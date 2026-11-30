<?php

namespace App\Controllers;

use App\Request;
use App\Response;
use App\Services\AuthService;

class AuthController
{
    public function __construct(private AuthService $auth)
    {
    }

    public function register(Request $request): Response
    {
        $user = $this->auth->register(
            (string) $request->input('name', ''),
            (string) $request->input('email', ''),
            (string) $request->input('password', ''),
        );
        return $this->signIn($user, 201);
    }

    public function login(Request $request): Response
    {
        $user = $this->auth->verifyCredentials(
            (string) $request->input('email', ''),
            (string) $request->input('password', ''),
        );
        return $this->signIn($user, 200);
    }

    public function logout(Request $request): Response
    {
        $this->auth->destroySession($request->cookies[AuthService::COOKIE_NAME] ?? null);
        return Response::json(['ok' => true])->withCookie(AuthService::COOKIE_NAME, '', time() - 3600);
    }

    /** GET /api/auth/me - who is signed in (user: null for visitors) */
    public function me(Request $request): Response
    {
        return Response::json(['user' => $this->auth->currentUser($request)]);
    }

    private function signIn(array $user, int $status): Response
    {
        $token = $this->auth->createSession($user['id']);
        return Response::json(['user' => $user], $status)
            ->withCookie(AuthService::COOKIE_NAME, $token, time() + AuthService::SESSION_DAYS * 86400);
    }
}
