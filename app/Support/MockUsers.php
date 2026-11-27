<?php

namespace App\Support;

/**
 * Mock authentication (mirrors invoicing/react stores/auth.ts).
 *
 * Any non-empty email/password logs in. The suggested demo account
 * (financeiro@contacerta.com / demo123) is shown on the login screen.
 */
class MockUsers
{
    public const DEMO_EMAIL = 'financeiro@contacerta.com';

    public const DEMO_PASSWORD = 'demo123';

    /**
     * @return array{id:int,name:string,email:string,role:string,company:string}|null
     */
    public function authenticate(string $email, string $password): ?array
    {
        if ($email === '' || $password === '') {
            return null;
        }

        $isDemo = $email === self::DEMO_EMAIL;
        $handle = explode('@', $email)[0] ?: 'Financeiro';
        $raw = trim(preg_replace('/[._-]/', ' ', $handle)) ?: 'Financeiro';
        $name = $isDemo ? 'Camila Duarte' : mb_strtoupper(mb_substr($raw, 0, 1)) . mb_substr($raw, 1);

        return [
            'id' => 1,
            'name' => $name,
            'email' => $email,
            'role' => 'Financeiro',
            'company' => 'Conta Certa Serviços',
        ];
    }

    /** @return array<string,mixed> */
    public function register(string $name, string $email, string $company = ''): array
    {
        return [
            'id' => 1,
            'name' => $name,
            'email' => $email,
            'role' => 'Financeiro',
            'company' => $company,
        ];
    }
}
