<?php

namespace App\Http\Controllers;

use App\Support\IvData;
use Illuminate\View\View;

class AppController extends Controller
{
    public function dashboard(): View
    {
        return view('pages.app.dashboard', ['pageTitle' => 'Visão geral']);
    }

    public function invoices(): View
    {
        return view('pages.app.invoices', ['pageTitle' => 'Faturas']);
    }

    /**
     * Documento imprimível. O id vem da rota para o Alpine hidratar a fatura
     * certa a partir do store (que pode conter faturas criadas pelo usuário).
     */
    public function invoiceDetail(int $id): View
    {
        $invoice = IvData::invoiceById($id);

        return view('pages.app.invoice-detail', [
            'pageTitle' => $invoice['number'] ?? 'Fatura',
            'invoiceId' => $id,
        ]);
    }

    public function quotes(): View
    {
        return view('pages.app.quotes', ['pageTitle' => 'Orçamentos']);
    }

    public function recurring(): View
    {
        return view('pages.app.recurring', ['pageTitle' => 'Recorrentes']);
    }

    public function clients(): View
    {
        return view('pages.app.clients', ['pageTitle' => 'Clientes']);
    }

    public function expenses(): View
    {
        return view('pages.app.expenses', ['pageTitle' => 'Despesas']);
    }

    public function reports(): View
    {
        return view('pages.app.reports', ['pageTitle' => 'Relatórios']);
    }

    public function settings(): View
    {
        return view('pages.app.settings', ['pageTitle' => 'Configurações']);
    }
}
