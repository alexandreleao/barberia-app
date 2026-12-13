<?php

namespace App\Http\Middleware;

use App\Models\AdminAuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AdminAuditMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        try {
            $data = $request->except([
                'password',
                'password_confirmation',
                'current_password',
                'token',
                'access_token',
                'refresh_token',
                'api_token',
                'secret',
                'client_secret',
                'authorization',
                'credit_card',
                'card_number',
                'cvv',
            ]);

            $data = $this->sanitize($data);

            AdminAuditLog::create([
                'user_id' => $request->user()?->id,
                'action' => $request->method(),
                'method' => $request->method(),
                'path' => '/' . ltrim($request->path(), '/'),
                'status_code' => $response->getStatusCode(),
                'description' => $this->description($request),
                'metadata' => $data,
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $response;
    }

    private function sanitize(array $data): array
    {
        $sensitive = [
            'password',
            'password_confirmation',
            'current_password',
            'token',
            'access_token',
            'refresh_token',
            'api_token',
            'secret',
            'client_secret',
            'authorization',
            'credit_card',
            'card_number',
            'cvv',
        ];

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $sensitive, true)) {
                unset($data[$key]);
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->sanitize($value);
            }
        }

        return $data;
    }

    private function description(Request $request): string
    {
        return match ($request->method()) {
            'POST' => 'Criação ou envio de dados',
            'PUT', 'PATCH' => 'Atualização de dados',
            'DELETE' => 'Exclusão de registro',
            default => 'Operação administrativa',
        };
    }
}
