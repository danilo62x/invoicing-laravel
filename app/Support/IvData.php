<?php

namespace App\Support;

/**
 * Canonical mock data + calculation core for the invoicing template — mirrors
 * invoicing/react src/data/{types,mock,query}.ts byte for byte in behaviour.
 *
 * Regra de ouro: `vencida` NUNCA é gravada. Ela é derivada de
 * (status === 'enviada' && dueAt < agora) por isOverdue() / effectiveStatus().
 *
 * Regras de cálculo (idênticas ao query.ts):
 *   total do item = quantity × unitPrice × (1 + taxRate/100)
 *   bruto         = Σ total dos itens  ( = subtotal + impostos )
 *   desconto      = valor fixo, ou percentual aplicado sobre o BRUTO
 *   total         = bruto − desconto        (nunca negativo)
 *   saldo         = total − Σ pagamentos    (nunca negativo)
 *
 * As datas são todas relativas a "hoje" (at(mesesAtras, dia)) para o mock
 * nunca envelhecer. As coleções resolvidas são serializadas em window.IV e
 * lidas pelas stores Alpine (iv-data), que replicam o store zustand.
 */
class IvData
{
    /* ── Imagens ─────────────────────────────────────────────────────────────
       Faturamento não tem foto de produto: só avatar de pessoa. */

    private const PEOPLE = [
        '1500648767791-00dcc994a43e',
        '1494790108377-be9c29b29330',
        '1507003211169-0a1dd7228f2d',
        '1438761681033-6461ffad8d80',
        '1633332755192-727a05c4013d',
        '1573496359142-b8d87734a5a2',
    ];

    private static function imgHash(string $s): int
    {
        $h = 0;
        for ($i = 0, $len = strlen($s); $i < $len; $i++) {
            $h = (($h * 31 + ord($s[$i])) & 0xFFFFFFFF);
        }

        return $h;
    }

    /** Avatar determinístico por seed (mesmo hash do ivImage() do React). */
    public static function image(string $seed, int $w = 160, int $h = 160): string
    {
        $id = self::PEOPLE[self::imgHash('iv-' . $seed) % count(self::PEOPLE)];

        return "https://images.unsplash.com/photo-{$id}?w={$w}&h={$h}&fit=crop&q=70&auto=format";
    }

    /* ── Datas ───────────────────────────────────────────────────────────────
       `at(2, 14)` é o dia 14 de dois meses atrás. No mês corrente o dia é
       limitado a hoje, então nenhuma emissão cai no futuro. */

    private static ?int $now = null;

    private static function now(): int
    {
        return self::$now ??= time();
    }

    private static function at(int $monthsAgo, int $day, int $hour = 10): string
    {
        $now = self::now();
        $year = (int) date('Y', $now);
        $month = (int) date('n', $now);

        // Primeiro dia do mês-alvo (mktime normaliza mês <= 0 / > 12).
        $base = mktime($hour, 30, 0, $month - $monthsAgo, 1, $year);
        $lastDay = (int) date('t', $base);
        $target = min($day, $lastDay);
        if ($monthsAgo <= 0) {
            $target = min($target, (int) date('j', $now));
        }

        return self::iso(mktime($hour, 30, 0, (int) date('n', $base), $target, (int) date('Y', $base)));
    }

    private static function iso(int $timestamp): string
    {
        return gmdate('Y-m-d\TH:i:s.000\Z', $timestamp);
    }

    /** ISO + N dias (mesma semântica de plusDays()/addDays() do React). */
    public static function addDays(string $iso, int $days): string
    {
        return self::iso(strtotime($iso) + $days * 86400);
    }

    /* ═══════════════════════════════════════════════════════════════════════
       Núcleo de cálculo — port de src/data/query.ts
       ══════════════════════════════════════════════════════════════════════ */

    /** Arredonda para centavos evitando o ruído de ponto flutuante. */
    public static function round2(float $value): float
    {
        return round($value, 2);
    }

    /** `quantity × unitPrice × (1 + taxRate/100)` — o item já com imposto. */
    public static function lineTotal(array $item): float
    {
        return self::round2($item['quantity'] * $item['unitPrice'] * (1 + $item['taxRate'] / 100));
    }

    /** Base do item, sem imposto. */
    public static function lineBase(array $item): float
    {
        return self::round2($item['quantity'] * $item['unitPrice']);
    }

    /** Imposto do item isolado. */
    public static function lineTax(array $item): float
    {
        return self::round2(($item['quantity'] * $item['unitPrice'] * $item['taxRate']) / 100);
    }

    /** Soma das bases (sem imposto e sem desconto). */
    public static function invoiceSubtotal(array $doc): float
    {
        $sum = 0.0;
        foreach ($doc['items'] as $item) {
            $sum += $item['quantity'] * $item['unitPrice'];
        }

        return self::round2($sum);
    }

    /** Soma dos impostos de todos os itens. */
    public static function invoiceTax(array $doc): float
    {
        $sum = 0.0;
        foreach ($doc['items'] as $item) {
            $sum += ($item['quantity'] * $item['unitPrice'] * $item['taxRate']) / 100;
        }

        return self::round2($sum);
    }

    /** Bruto: subtotal + impostos, antes do desconto. */
    public static function invoiceGross(array $doc): float
    {
        return self::round2(self::invoiceSubtotal($doc) + self::invoiceTax($doc));
    }

    /**
     * Desconto em reais. `percentual` incide sobre o BRUTO (subtotal +
     * impostos); `valor` é o próprio número. Nunca passa do bruto.
     */
    public static function invoiceDiscountValue(array $doc): float
    {
        $gross = self::invoiceGross($doc);
        $raw = ($doc['discountKind'] ?? 'valor') === 'percentual'
            ? ($gross * $doc['discount']) / 100
            : $doc['discount'];

        return self::round2(min(max($raw, 0), $gross));
    }

    /** Total a pagar: bruto − desconto. */
    public static function invoiceTotal(array $doc): float
    {
        return self::round2(max(self::invoiceGross($doc) - self::invoiceDiscountValue($doc), 0));
    }

    /** Soma dos pagamentos registrados. */
    public static function invoicePaid(array $invoice): float
    {
        $sum = 0.0;
        foreach ($invoice['payments'] as $p) {
            $sum += $p['amount'];
        }

        return self::round2($sum);
    }

    /** Saldo em aberto: total − pagamentos (nunca negativo). */
    public static function invoiceBalance(array $invoice): float
    {
        return self::round2(max(self::invoiceTotal($invoice) - self::invoicePaid($invoice), 0));
    }

    /** Quanto do total já foi quitado, 0–100. */
    public static function invoicePaidPercent(array $invoice): int
    {
        $total = self::invoiceTotal($invoice);
        if ($total <= 0) {
            return 0;
        }

        return (int) min(100, round((self::invoicePaid($invoice) / $total) * 100));
    }

    /** Pagamento parcial: tem pagamento, mas ainda sobra saldo. */
    public static function isPartiallyPaid(array $invoice): bool
    {
        return count($invoice['payments']) > 0 && self::invoiceBalance($invoice) > 0;
    }

    /* ── Vencimento (derivado, nunca gravado) ─────────────────────────────── */

    /** Fatura enviada cujo vencimento já passou. */
    public static function isOverdue(array $invoice, ?int $ref = null): bool
    {
        return $invoice['status'] === 'enviada' && strtotime($invoice['dueAt']) < ($ref ?? self::now());
    }

    /** Status mostrado na interface — `vencida` entra aqui, nunca no store. */
    public static function effectiveStatus(array $invoice, ?int $ref = null): string
    {
        return self::isOverdue($invoice, $ref) ? 'vencida' : $invoice['status'];
    }

    /** Dias de atraso (0 quando não está vencida). */
    public static function daysOverdue(array $invoice, ?int $ref = null): int
    {
        if (! self::isOverdue($invoice, $ref)) {
            return 0;
        }

        return max(1, (int) floor((($ref ?? self::now()) - strtotime($invoice['dueAt'])) / 86400));
    }

    /** Dias que faltam para vencer (negativo quando já venceu). */
    public static function daysUntilDue(array $invoice, ?int $ref = null): int
    {
        return (int) ceil((strtotime($invoice['dueAt']) - ($ref ?? self::now())) / 86400);
    }

    /** Faturas em aberto que vencem nos próximos `days` dias, da mais próxima. */
    public static function upcomingDue(array $invoices, int $days = 15, ?int $ref = null): array
    {
        $rows = array_values(array_filter(
            $invoices,
            fn ($inv) => $inv['status'] === 'enviada'
                && ! self::isOverdue($inv, $ref)
                && self::daysUntilDue($inv, $ref) <= $days
        ));
        usort($rows, fn ($a, $b) => strtotime($a['dueAt']) <=> strtotime($b['dueAt']));

        return $rows;
    }

    /* ── Totais de carteira ───────────────────────────────────────────────── */

    /** A receber: saldo de tudo que está enviado (inclui o que já venceu). */
    public static function receivable(array $invoices): float
    {
        $sum = 0.0;
        foreach ($invoices as $inv) {
            if ($inv['status'] === 'enviada') {
                $sum += self::invoiceBalance($inv);
            }
        }

        return self::round2($sum);
    }

    /** Vencido: saldo apenas das faturas em atraso. */
    public static function overdueTotal(array $invoices, ?int $ref = null): float
    {
        $sum = 0.0;
        foreach ($invoices as $inv) {
            if (self::isOverdue($inv, $ref)) {
                $sum += self::invoiceBalance($inv);
            }
        }

        return self::round2($sum);
    }

    /** Chave `YYYY-MM` de uma data ISO. */
    public static function monthKey(string $iso): string
    {
        return date('Y-m', strtotime($iso));
    }

    /** Recebido no mês: soma dos pagamentos com data dentro do mês (month 0–11). */
    public static function receivedInMonth(array $invoices, int $year, int $month): float
    {
        $key = sprintf('%04d-%02d', $year, $month + 1);
        $sum = 0.0;
        foreach ($invoices as $inv) {
            foreach ($inv['payments'] as $p) {
                if (self::monthKey($p['at']) === $key) {
                    $sum += $p['amount'];
                }
            }
        }

        return self::round2($sum);
    }

    /** Despesas lançadas no mês (month 0–11). */
    public static function expensesInMonth(array $expenses, int $year, int $month): float
    {
        $key = sprintf('%04d-%02d', $year, $month + 1);
        $sum = 0.0;
        foreach ($expenses as $e) {
            if (self::monthKey($e['at']) === $key) {
                $sum += $e['amount'];
            }
        }

        return self::round2($sum);
    }

    /** Saldo projetado: caixa recebido no mês + a receber − despesas do mês. */
    public static function projectedBalance(array $invoices, array $expenses, ?int $ref = null): float
    {
        $ref ??= self::now();
        $received = self::receivedInMonth($invoices, (int) date('Y', $ref), (int) date('n', $ref) - 1);
        $spent = self::expensesInMonth($expenses, (int) date('Y', $ref), (int) date('n', $ref) - 1);

        return self::round2($received + self::receivable($invoices) - $spent);
    }

    /* ── Séries e agrupamentos ────────────────────────────────────────────── */

    private const MONTH_SHORT = [
        'pt-BR' => ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'],
        'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        'es' => ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sept', 'oct', 'nov', 'dic'],
    ];

    private static function monthLabel(int $timestamp, string $lang): string
    {
        $names = self::MONTH_SHORT[$lang] ?? self::MONTH_SHORT['pt-BR'];

        return $names[(int) date('n', $timestamp) - 1] . '/' . substr(date('Y', $timestamp), 2);
    }

    /** Entradas (pagamentos recebidos) × saídas (despesas) nos últimos N meses. */
    public static function revenueByMonth(
        array $invoices,
        array $expenses,
        int $months = 6,
        string $lang = 'pt-BR',
        ?int $ref = null
    ): array {
        $ref ??= self::now();
        $points = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ts = mktime(12, 0, 0, (int) date('n', $ref) - $i, 1, (int) date('Y', $ref));
            $revenue = self::receivedInMonth($invoices, (int) date('Y', $ts), (int) date('n', $ts) - 1);
            $spent = self::expensesInMonth($expenses, (int) date('Y', $ts), (int) date('n', $ts) - 1);
            $points[] = [
                'key' => date('Y-m', $ts),
                'label' => self::monthLabel($ts, $lang),
                'revenue' => $revenue,
                'expenses' => $spent,
                'net' => self::round2($revenue - $spent),
            ];
        }

        return $points;
    }

    /** @param array{from?:string,to?:string}|null $range */
    private static function inRange(string $iso, ?array $range): bool
    {
        if (! $range) {
            return true;
        }
        $t = strtotime($iso);
        if (! empty($range['from']) && $t < strtotime($range['from'])) {
            return false;
        }
        if (! empty($range['to']) && $t > strtotime($range['to'])) {
            return false;
        }

        return true;
    }

    /** Faturas que contam como receita: emitidas e não canceladas. */
    private static function billable(array $invoices, ?array $range = null): array
    {
        return array_values(array_filter(
            $invoices,
            fn ($inv) => $inv['status'] !== 'rascunho'
                && $inv['status'] !== 'cancelada'
                && self::inRange($inv['issuedAt'], $range)
        ));
    }

    /** Receita faturada por cliente, ordenada do maior para o menor. */
    public static function revenueByClient(array $invoices, array $clients, ?array $range = null): array
    {
        $rows = [];
        foreach (self::billable($invoices, $range) as $inv) {
            $id = $inv['clientId'];
            $rows[$id] ??= ['amount' => 0.0, 'invoices' => 0];
            $rows[$id]['amount'] += self::invoiceTotal($inv);
            $rows[$id]['invoices']++;
        }
        $total = array_sum(array_column($rows, 'amount'));

        $out = [];
        foreach ($rows as $clientId => $row) {
            $name = '—';
            foreach ($clients as $c) {
                if ($c['id'] === $clientId) {
                    $name = $c['name'];
                    break;
                }
            }
            $out[] = [
                'clientId' => (int) $clientId,
                'name' => $name,
                'amount' => self::round2($row['amount']),
                'share' => $total > 0 ? (int) round(($row['amount'] / $total) * 100) : 0,
                'invoices' => $row['invoices'],
            ];
        }
        usort($out, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        return $out;
    }

    /** Receita por serviço (descrição do item), ordenada do maior para o menor. */
    public static function revenueByService(array $invoices, ?array $range = null): array
    {
        $rows = [];
        foreach (self::billable($invoices, $range) as $inv) {
            foreach ($inv['items'] as $item) {
                $key = trim($item['description']);
                $rows[$key] ??= ['amount' => 0.0, 'quantity' => 0.0];
                $rows[$key]['amount'] += self::lineTotal($item);
                $rows[$key]['quantity'] += $item['quantity'];
            }
        }
        $total = array_sum(array_column($rows, 'amount'));

        $out = [];
        foreach ($rows as $description => $row) {
            $out[] = [
                'description' => (string) $description,
                'amount' => self::round2($row['amount']),
                'quantity' => self::round2($row['quantity']),
                'share' => $total > 0 ? (int) round(($row['amount'] / $total) * 100) : 0,
            ];
        }
        usort($out, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        return $out;
    }

    /** Despesas somadas por categoria. */
    public static function expensesByCategory(array $expenses, ?array $range = null): array
    {
        $rows = [];
        foreach ($expenses as $e) {
            if (! self::inRange($e['at'], $range)) {
                continue;
            }
            $rows[$e['category']] ??= ['amount' => 0.0, 'count' => 0];
            $rows[$e['category']]['amount'] += $e['amount'];
            $rows[$e['category']]['count']++;
        }
        $total = array_sum(array_column($rows, 'amount'));

        $out = [];
        foreach ($rows as $category => $row) {
            $out[] = [
                'category' => (string) $category,
                'amount' => self::round2($row['amount']),
                'share' => $total > 0 ? (int) round(($row['amount'] / $total) * 100) : 0,
                'count' => $row['count'],
            ];
        }
        usort($out, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        return $out;
    }

    /**
     * DRE simplificada do período. Receita = faturas emitidas e não canceladas
     * (competência); despesas separadas entre dedutíveis e não dedutíveis.
     */
    public static function simplifiedIncomeStatement(array $invoices, array $expenses, ?array $range = null): array
    {
        $rows = self::billable($invoices, $range);
        $revenue = 0.0;
        $taxes = 0.0;
        foreach ($rows as $inv) {
            $revenue += self::invoiceTotal($inv);
            $taxes += self::invoiceTax($inv);
        }
        $revenue = self::round2($revenue);
        $taxes = self::round2($taxes);

        $deductible = 0.0;
        $nonDeductible = 0.0;
        foreach ($expenses as $e) {
            if (! self::inRange($e['at'], $range)) {
                continue;
            }
            if ($e['deductible']) {
                $deductible += $e['amount'];
            } else {
                $nonDeductible += $e['amount'];
            }
        }
        $deductible = self::round2($deductible);
        $nonDeductible = self::round2($nonDeductible);
        $totalExpenses = self::round2($deductible + $nonDeductible);

        $grossProfit = self::round2($revenue - $taxes);
        $netProfit = self::round2($grossProfit - $totalExpenses);

        return [
            'revenue' => $revenue,
            'taxes' => $taxes,
            'deductibleExpenses' => $deductible,
            'nonDeductibleExpenses' => $nonDeductible,
            'totalExpenses' => $totalExpenses,
            'grossProfit' => $grossProfit,
            'netProfit' => $netProfit,
            'margin' => $revenue > 0 ? self::round2(($netProfit / $revenue) * 100) : 0,
        ];
    }

    /**
     * Impostos estimados do período: o destacado nos itens mais a provisão do
     * Simples Nacional sobre o faturamento.
     */
    public static function estimatedTaxes(array $invoices, ?array $range = null, float $simplesRate = 6): array
    {
        $rows = self::billable($invoices, $range);
        $base = 0.0;
        $itemTaxes = 0.0;
        foreach ($rows as $inv) {
            $base += self::invoiceTotal($inv);
            $itemTaxes += self::invoiceTax($inv);
        }
        $base = self::round2($base);
        $itemTaxes = self::round2($itemTaxes);
        $simples = self::round2(($base * $simplesRate) / 100);

        return [
            'base' => $base,
            'itemTaxes' => $itemTaxes,
            'simples' => $simples,
            'simplesRate' => $simplesRate,
            'total' => self::round2($itemTaxes + $simples),
        ];
    }

    /* ── Numeração ────────────────────────────────────────────────────────── */

    /** `invoicePrefix` + `nextNumber` com 4 dígitos — ex.: `CC-0025`. */
    public static function nextInvoiceNumber(array $profile): string
    {
        return $profile['invoicePrefix'] . str_pad((string) $profile['nextNumber'], 4, '0', STR_PAD_LEFT);
    }

    /** Numeração dos orçamentos, derivada do mesmo prefixo. */
    public static function nextQuoteNumber(array $profile, array $quotes): string
    {
        $seq = count($quotes) + 1;
        $prefix = preg_replace('/^[A-Z]+/', 'ORC', $profile['invoicePrefix']);

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /* ── Ciclos ───────────────────────────────────────────────────────────── */

    private const CYCLE_MONTHS = ['mensal' => 1, 'trimestral' => 3, 'semestral' => 6, 'anual' => 12];

    /** Próxima emissão de uma assinatura a partir da data informada. */
    public static function advanceCycle(string $iso, string $cycle): string
    {
        $t = strtotime($iso);

        return self::iso(mktime(
            (int) date('H', $t),
            (int) date('i', $t),
            (int) date('s', $t),
            (int) date('n', $t) + self::CYCLE_MONTHS[$cycle],
            (int) date('j', $t),
            (int) date('Y', $t)
        ));
    }

    /** Valor anualizado de uma assinatura (MRR/ARR da tela de recorrentes). */
    public static function recurringAnnualValue(array $items, string $cycle): float
    {
        $perCycle = 0.0;
        foreach ($items as $item) {
            $perCycle += self::lineTotal($item);
        }

        return self::round2(($perCycle * 12) / self::CYCLE_MONTHS[$cycle]);
    }

    /** Receita recorrente mensal equivalente. */
    public static function monthlyRecurringRevenue(array $items, string $cycle): float
    {
        return self::round2(self::recurringAnnualValue($items, $cycle) / 12);
    }

    /* ── Filtros de lista ─────────────────────────────────────────────────── */

    /** Filtro da tela de faturas — `status: 'vencida'` usa o status efetivo. */
    public static function filterInvoices(array $invoices, array $clients, array $filter, ?int $ref = null): array
    {
        $term = strtolower(trim($filter['search'] ?? ''));

        return array_values(array_filter($invoices, function ($inv) use ($filter, $clients, $term, $ref) {
            $status = $filter['status'] ?? 'todas';
            if ($status && $status !== 'todas' && self::effectiveStatus($inv, $ref) !== $status) {
                return false;
            }
            $clientId = $filter['clientId'] ?? 'todos';
            if ($clientId && $clientId !== 'todos' && $inv['clientId'] !== $clientId) {
                return false;
            }
            if (! empty($filter['from']) && strtotime($inv['issuedAt']) < strtotime($filter['from'])) {
                return false;
            }
            if (! empty($filter['to']) && strtotime($inv['issuedAt']) > strtotime($filter['to'])) {
                return false;
            }
            if ($term !== '') {
                $client = self::clientById($clients, $inv['clientId']);
                $haystack = strtolower(implode(' ', [
                    $inv['number'],
                    $client['name'] ?? '',
                    $client['legalName'] ?? '',
                    $inv['notes'],
                ]));
                if (! str_contains($haystack, $term)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /** Extrato do cliente: faturas + total faturado, recebido e em aberto. */
    public static function clientStatement(array $invoices, int $clientId, ?int $ref = null): array
    {
        $rows = array_values(array_filter($invoices, fn ($inv) => $inv['clientId'] === $clientId));
        usort($rows, fn ($a, $b) => strtotime($b['issuedAt']) <=> strtotime($a['issuedAt']));

        $billed = 0.0;
        $received = 0.0;
        $open = 0.0;
        $overdue = 0.0;
        foreach ($rows as $inv) {
            if ($inv['status'] !== 'rascunho' && $inv['status'] !== 'cancelada') {
                $billed += self::invoiceTotal($inv);
            }
            $received += self::invoicePaid($inv);
            if ($inv['status'] === 'enviada') {
                $open += self::invoiceBalance($inv);
            }
            if (self::isOverdue($inv, $ref)) {
                $overdue += self::invoiceBalance($inv);
            }
        }

        return [
            'invoices' => $rows,
            'billed' => self::round2($billed),
            'received' => self::round2($received),
            'open' => self::round2($open),
            'overdue' => self::round2($overdue),
        ];
    }

    /** Contagem por status efetivo, para os chips de filtro. */
    public static function invoiceStatusCounts(array $invoices, ?int $ref = null): array
    {
        $counts = ['rascunho' => 0, 'enviada' => 0, 'paga' => 0, 'vencida' => 0, 'cancelada' => 0];
        foreach ($invoices as $inv) {
            $counts[self::effectiveStatus($inv, $ref)]++;
        }

        return $counts;
    }

    /* ── Lookups ──────────────────────────────────────────────────────────── */

    public static function clientById(array $clients, int $id): ?array
    {
        foreach ($clients as $c) {
            if ($c['id'] === $id) {
                return $c;
            }
        }

        return null;
    }

    public static function invoiceById(int $id): ?array
    {
        foreach (self::invoices() as $inv) {
            if ($inv['id'] === $id) {
                return $inv;
            }
        }

        return null;
    }

    /* ═══════════════════════════════════════════════════════════════════════
       Dados — port de src/data/mock.ts
       ══════════════════════════════════════════════════════════════════════ */

    /** Perfil da empresa emitente. */
    public static function company(): array
    {
        return [
            'name' => 'Conta Certa Serviços',
            'legalName' => 'Conta Certa Serviços Digitais Ltda',
            'taxId' => '18.472.905/0001-64',
            'address' => 'Av. Paulista, 1842 — cj. 156, Bela Vista, São Paulo/SP, 01310-200',
            'email' => 'financeiro@contacerta.com',
            'phone' => '+55 11 4003-2210',
            'logoText' => 'CC',
            'invoicePrefix' => 'CC-',
            'nextNumber' => 25,
            'defaultTaxRate' => 5,
            'defaultTermDays' => 15,
        ];
    }

    /** 10 clientes. @return list<array<string,mixed>> */
    public static function clients(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Padaria Pão de Ouro',
                'legalName' => 'Pão de Ouro Alimentos Ltda',
                'taxId' => '07.418.226/0001-31',
                'email' => 'contato@paodeouro.com.br',
                'phone' => '(11) 3255-8140',
                'address' => 'Rua Sete de Abril, 220 — República, São Paulo/SP',
                'paymentTermDays' => 15,
                'notes' => 'Fecha o mês no dia 25. Prefere PIX.',
            ],
            [
                'id' => 2,
                'name' => 'Clínica Vida Plena',
                'legalName' => 'Vida Plena Serviços Médicos S/S',
                'taxId' => '19.664.503/0001-08',
                'email' => 'administrativo@vidaplena.com.br',
                'phone' => '(11) 3812-7744',
                'address' => 'Av. Angélica, 1980 — Higienópolis, São Paulo/SP',
                'paymentTermDays' => 30,
                'notes' => 'Nota fiscal precisa do número do contrato no corpo.',
            ],
            [
                'id' => 3,
                'name' => 'Advocacia Ribeiro & Sousa',
                'legalName' => 'Ribeiro e Sousa Sociedade de Advogados',
                'taxId' => '23.905.771/0001-55',
                'email' => 'financeiro@ribeirosousa.adv.br',
                'phone' => '(11) 3061-2290',
                'address' => 'Rua Bela Cintra, 934 — Consolação, São Paulo/SP',
                'paymentTermDays' => 30,
                'notes' => 'Retém ISS na fonte. Confirmar antes de emitir.',
            ],
            [
                'id' => 4,
                'name' => 'Mercado Bom Preço',
                'legalName' => 'Bom Preço Comércio de Alimentos Eireli',
                'taxId' => '11.238.640/0001-77',
                'email' => 'compras@mercadobompreco.com.br',
                'phone' => '(11) 2954-6633',
                'address' => 'Av. Guilherme Cotching, 1450 — Vila Maria, São Paulo/SP',
                'paymentTermDays' => 30,
                'notes' => 'Pagamento só às sextas-feiras.',
            ],
            [
                'id' => 5,
                'name' => 'Studio Alfa Arquitetura',
                'legalName' => 'Alfa Projetos e Arquitetura Ltda',
                'taxId' => '30.117.489/0001-12',
                'email' => 'contato@studioalfa.arq.br',
                'phone' => '(11) 3384-9012',
                'address' => 'Rua Harmonia, 512 — Vila Madalena, São Paulo/SP',
                'paymentTermDays' => 20,
                'notes' => 'Aprova orçamento por e-mail antes da emissão.',
            ],
            [
                'id' => 6,
                'name' => 'Transportes Andrade',
                'legalName' => 'Andrade Logística e Transportes Ltda',
                'taxId' => '08.556.302/0001-49',
                'email' => 'financeiro@transportesandrade.com.br',
                'phone' => '(11) 4412-0088',
                'address' => 'Rod. Anhanguera, km 26 — Cajamar/SP',
                'paymentTermDays' => 15,
                'notes' => 'Boleto com 3 dias de antecedência.',
            ],
            [
                'id' => 7,
                'name' => 'Café Serra Azul',
                'legalName' => 'Serra Azul Cafés Especiais Ltda',
                'taxId' => '35.720.118/0001-90',
                'email' => 'ola@cafeserraazul.com.br',
                'phone' => '(35) 3721-4455',
                'address' => 'Praça Barão do Rio Branco, 88 — Poços de Caldas/MG',
                'paymentTermDays' => 15,
                'notes' => 'Sazonal: concentra investimento entre março e agosto.',
            ],
            [
                'id' => 8,
                'name' => 'Óptica Visão Clara',
                'legalName' => 'Visão Clara Comércio Óptico Ltda',
                'taxId' => '14.883.067/0001-24',
                'email' => 'gerencia@visaoclara.com.br',
                'phone' => '(11) 2088-3311',
                'address' => 'Rua Voluntários da Pátria, 1360 — Santana, São Paulo/SP',
                'paymentTermDays' => 30,
                'notes' => 'Duas lojas, faturamento centralizado no CNPJ matriz.',
            ],
            [
                'id' => 9,
                'name' => 'TechNova Sistemas',
                'legalName' => 'TechNova Desenvolvimento de Software Ltda',
                'taxId' => '41.209.336/0001-06',
                'email' => 'contas@technova.dev',
                'phone' => '(11) 3090-7788',
                'address' => 'Rua Fidêncio Ramos, 300 — Vila Olímpia, São Paulo/SP',
                'paymentTermDays' => 20,
                'notes' => 'Portal de fornecedores próprio; anexar XML da NFS-e.',
            ],
            [
                'id' => 10,
                'name' => 'Academia Corpo & Movimento',
                'legalName' => 'Corpo e Movimento Atividades Físicas Ltda',
                'taxId' => '27.640.915/0001-83',
                'email' => 'financeiro@corpoemovimento.fit',
                'phone' => '(11) 5044-1902',
                'address' => 'Av. Adolfo Pinheiro, 1001 — Santo Amaro, São Paulo/SP',
                'paymentTermDays' => 30,
                'notes' => 'Contrato anual com reajuste em janeiro.',
            ],
        ];
    }

    /* ── Catálogo de serviços usados nos itens ────────────────────────────── */

    private static function it(string $description, float $quantity, float $unitPrice, float $taxRate): array
    {
        return [
            'description' => $description,
            'quantity' => $quantity,
            'unitPrice' => $unitPrice,
            'taxRate' => $taxRate,
        ];
    }

    /** Catálogo `S` do mock.ts. */
    private static function s(string $key, ?float $arg = null): array
    {
        return match ($key) {
            'contabil' => self::it('Consultoria contábil — mensalidade', 1, 890, 5),
            'manutencao' => self::it('Manutenção de sistema — plano Essencial', 1, 1250, 3),
            'suporte' => self::it('Suporte técnico avulso (hora)', $arg ?? 6, 140, 5),
            'erp' => self::it('Integração com ERP', 1, 2750, 5),
            'identidade' => self::it('Identidade visual — pacote completo', 1, 4500, 5),
            'trafego' => self::it('Gestão de tráfego pago', 1, 1800, 2),
            'emailMkt' => self::it('Campanha de e-mail marketing', 1, 1150, 2),
            'seo' => self::it('Consultoria de SEO', 1, 1600, 2),
            'rede' => self::it('Instalação de rede e cabeamento', 1, 3900, 3),
            'foto' => self::it('Fotografia de produto (diária)', $arg ?? 2, 950, 5),
            'agendamento' => self::it('Sistema de agendamento — implantação', 1, 5200, 5),
            'fiscal' => self::it('Relatório fiscal trimestral', 1, 640, 5),
            'juridico' => self::it('Assessoria jurídica — retainer', 1, 2400, 5),
            'auditoria' => self::it('Auditoria de processos', 1, 3200, 3),
            'treinamento' => self::it('Treinamento de equipe (hora)', $arg ?? 8, 180, 5),
            'licenca' => self::it('Licença de software — por usuário', $arg ?? 5, 89, 0),
            'hospedagem' => self::it('Hospedagem gerenciada (mês)', $arg ?? 12, 129, 0),
            'site' => self::it('Desenvolvimento de site institucional', 1, 6800, 5),
        };
    }

    private const TERMS_15 = 'Pagamento em até 15 dias corridos. Após o vencimento, multa de 2% e juros de 1% ao mês.';

    private const TERMS_30 = 'Pagamento em até 30 dias corridos. Após o vencimento, multa de 2% e juros de 1% ao mês.';

    /**
     * 24 faturas cobrindo 6 meses e os 5 status. As parcelas são declaradas em
     * FRAÇÃO do total e convertidas em reais pelo próprio invoiceTotal(); a
     * última parcela recebe a diferença, então Σ pagamentos == total sempre.
     */
    private static function invoiceSeeds(): array
    {
        return [
            // ── 5 meses atrás ────────────────────────────────────────────────
            ['id' => 1, 'number' => 'CC-0001', 'clientId' => 1, 'monthsAgo' => 5, 'day' => 4, 'termDays' => 15,
                'items' => [self::s('contabil')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Competência do mês anterior.', 'recurringId' => null,
                'payments' => [['fraction' => 1, 'monthsAgo' => 5, 'day' => 16, 'method' => 'pix']]],
            ['id' => 2, 'number' => 'CC-0002', 'clientId' => 3, 'monthsAgo' => 5, 'day' => 8, 'termDays' => 30,
                'items' => [self::s('manutencao'), self::s('suporte', 6)], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Inclui 6h de suporte fora do plano.', 'recurringId' => 1,
                'payments' => [['fraction' => 1, 'monthsAgo' => 4, 'day' => 2, 'method' => 'transferencia']]],
            ['id' => 3, 'number' => 'CC-0003', 'clientId' => 9, 'monthsAgo' => 5, 'day' => 15, 'termDays' => 20,
                'items' => [self::s('erp')], 'discount' => 250, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Desconto acordado pela antecipação do escopo.', 'recurringId' => null,
                'payments' => [['fraction' => 1, 'monthsAgo' => 5, 'day' => 28, 'method' => 'boleto']]],
            ['id' => 4, 'number' => 'CC-0004', 'clientId' => 5, 'monthsAgo' => 5, 'day' => 22, 'termDays' => 30,
                'items' => [self::s('identidade')], 'discount' => 10, 'discountKind' => 'percentual', 'status' => 'paga',
                'notes' => 'Projeto fechado em duas parcelas.', 'recurringId' => null,
                'payments' => [
                    ['fraction' => 0.5, 'monthsAgo' => 4, 'day' => 6, 'method' => 'pix', 'note' => 'Entrada'],
                    ['fraction' => 0.5, 'monthsAgo' => 4, 'day' => 20, 'method' => 'transferencia', 'note' => 'Parcela final'],
                ]],

            // ── 4 meses atrás ────────────────────────────────────────────────
            ['id' => 5, 'number' => 'CC-0005', 'clientId' => 2, 'monthsAgo' => 4, 'day' => 3, 'termDays' => 30,
                'items' => [self::s('manutencao')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Contrato 2024/117.', 'recurringId' => 1,
                'payments' => [['fraction' => 1, 'monthsAgo' => 4, 'day' => 28, 'method' => 'pix']]],
            ['id' => 6, 'number' => 'CC-0006', 'clientId' => 4, 'monthsAgo' => 4, 'day' => 9, 'termDays' => 15,
                'items' => [self::s('trafego')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Verba de mídia cobrada à parte pelo cliente.', 'recurringId' => null,
                'payments' => [['fraction' => 1, 'monthsAgo' => 4, 'day' => 23, 'method' => 'pix']]],
            ['id' => 7, 'number' => 'CC-0007', 'clientId' => 7, 'monthsAgo' => 4, 'day' => 17, 'termDays' => 30,
                'items' => [self::s('emailMkt'), self::s('seo')], 'discount' => 100, 'discountKind' => 'valor', 'status' => 'cancelada',
                'notes' => 'Cancelada a pedido do cliente — escopo adiado para o próximo semestre.',
                'recurringId' => null, 'payments' => []],
            ['id' => 8, 'number' => 'CC-0008', 'clientId' => 6, 'monthsAgo' => 4, 'day' => 24, 'termDays' => 30,
                'items' => [self::s('rede')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Obra do CD de Cajamar.', 'recurringId' => null,
                'payments' => [['fraction' => 1, 'monthsAgo' => 3, 'day' => 20, 'method' => 'transferencia']]],

            // ── 3 meses atrás ────────────────────────────────────────────────
            ['id' => 9, 'number' => 'CC-0009', 'clientId' => 8, 'monthsAgo' => 3, 'day' => 5, 'termDays' => 15,
                'items' => [self::s('foto', 2)], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Duas diárias para o catálogo de armações.', 'recurringId' => null,
                'payments' => [['fraction' => 1, 'monthsAgo' => 3, 'day' => 16, 'method' => 'pix']]],
            ['id' => 10, 'number' => 'CC-0010', 'clientId' => 10, 'monthsAgo' => 3, 'day' => 11, 'termDays' => 30,
                'items' => [self::s('agendamento')], 'discount' => 5, 'discountKind' => 'percentual', 'status' => 'paga',
                'notes' => 'Implantação concluída com treinamento incluso.', 'recurringId' => null,
                'payments' => [
                    ['fraction' => 0.4, 'monthsAgo' => 3, 'day' => 23, 'method' => 'boleto', 'note' => 'Sinal de 40%'],
                    ['fraction' => 0.6, 'monthsAgo' => 2, 'day' => 9, 'method' => 'transferencia', 'note' => 'Saldo na entrega'],
                ]],
            ['id' => 11, 'number' => 'CC-0011', 'clientId' => 1, 'monthsAgo' => 3, 'day' => 18, 'termDays' => 15,
                'items' => [self::s('contabil')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'enviada',
                'notes' => 'Cliente pediu segunda via por e-mail.', 'recurringId' => null, 'payments' => []],
            ['id' => 12, 'number' => 'CC-0012', 'clientId' => 3, 'monthsAgo' => 3, 'day' => 26, 'termDays' => 30,
                'items' => [self::s('fiscal'), self::s('juridico')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Fechamento do trimestre.', 'recurringId' => 3,
                'payments' => [['fraction' => 1, 'monthsAgo' => 2, 'day' => 22, 'method' => 'boleto']]],

            // ── 2 meses atrás ────────────────────────────────────────────────
            ['id' => 13, 'number' => 'CC-0013', 'clientId' => 2, 'monthsAgo' => 2, 'day' => 2, 'termDays' => 30,
                'items' => [self::s('manutencao')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'cancelada',
                'notes' => 'Emitida em duplicidade — substituída pela CC-0021.', 'recurringId' => 1, 'payments' => []],
            ['id' => 14, 'number' => 'CC-0014', 'clientId' => 9, 'monthsAgo' => 2, 'day' => 10, 'termDays' => 20,
                'items' => [self::s('auditoria')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'enviada',
                'notes' => 'Cliente pagou 40% e negociou o saldo para o fechamento do trimestre.',
                'recurringId' => null,
                'payments' => [['fraction' => 0.4, 'monthsAgo' => 0, 'day' => 10, 'method' => 'pix', 'note' => 'Pagamento parcial']]],
            ['id' => 15, 'number' => 'CC-0015', 'clientId' => 5, 'monthsAgo' => 2, 'day' => 16, 'termDays' => 30,
                'items' => [self::s('treinamento', 8)], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Turma de 12 pessoas, presencial.', 'recurringId' => null,
                'payments' => [['fraction' => 1, 'monthsAgo' => 1, 'day' => 9, 'method' => 'transferencia']]],
            ['id' => 16, 'number' => 'CC-0016', 'clientId' => 6, 'monthsAgo' => 2, 'day' => 23, 'termDays' => 15,
                'items' => [self::s('suporte', 6)], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'enviada',
                'notes' => 'Chamados do mês fora do contrato.', 'recurringId' => null, 'payments' => []],

            // ── 1 mês atrás ──────────────────────────────────────────────────
            ['id' => 17, 'number' => 'CC-0017', 'clientId' => 4, 'monthsAgo' => 1, 'day' => 4, 'termDays' => 30,
                'items' => [self::s('licenca', 5), self::s('hospedagem', 12)], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'paga',
                'notes' => 'Renovação anual de licenças e hospedagem.', 'recurringId' => 4,
                'payments' => [['fraction' => 1, 'monthsAgo' => 0, 'day' => 5, 'method' => 'boleto']]],
            ['id' => 18, 'number' => 'CC-0018', 'clientId' => 7, 'monthsAgo' => 1, 'day' => 6, 'termDays' => 15,
                'items' => [self::s('seo')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'enviada',
                'notes' => 'Segunda cobrança enviada; sem retorno até agora.', 'recurringId' => null, 'payments' => []],
            ['id' => 19, 'number' => 'CC-0019', 'clientId' => 10, 'monthsAgo' => 1, 'day' => 19, 'termDays' => 30,
                'items' => [self::s('manutencao')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'rascunho',
                'notes' => 'Aguardando confirmação do reajuste contratual.', 'recurringId' => 1, 'payments' => []],
            ['id' => 20, 'number' => 'CC-0020', 'clientId' => 8, 'monthsAgo' => 1, 'day' => 8, 'termDays' => 15,
                'items' => [self::s('site')], 'discount' => 500, 'discountKind' => 'valor', 'status' => 'enviada',
                'notes' => 'Entrada de 35% recebida; saldo previsto para a entrega da segunda fase.',
                'recurringId' => null,
                'payments' => [['fraction' => 0.35, 'monthsAgo' => 1, 'day' => 22, 'method' => 'transferencia', 'note' => 'Entrada de 35%']]],

            // ── Mês corrente ─────────────────────────────────────────────────
            ['id' => 21, 'number' => 'CC-0021', 'clientId' => 2, 'monthsAgo' => 0, 'day' => 20, 'termDays' => 15,
                'items' => [self::s('manutencao')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'enviada',
                'notes' => 'Substitui a CC-0013.', 'recurringId' => 1, 'payments' => []],
            ['id' => 22, 'number' => 'CC-0022', 'clientId' => 9, 'monthsAgo' => 0, 'day' => 24, 'termDays' => 30,
                'items' => [self::s('suporte', 6), self::s('hospedagem', 3)], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'enviada',
                'notes' => 'Anexar XML da NFS-e no portal do cliente.', 'recurringId' => 2, 'payments' => []],
            ['id' => 23, 'number' => 'CC-0023', 'clientId' => 5, 'monthsAgo' => 0, 'day' => 26, 'termDays' => 20,
                'items' => [self::s('foto', 2)], 'discount' => 5, 'discountKind' => 'percentual', 'status' => 'enviada',
                'notes' => 'Metade paga no ato; saldo combinado para a entrega dos arquivos.',
                'recurringId' => null,
                'payments' => [['fraction' => 0.5, 'monthsAgo' => 0, 'day' => 28, 'method' => 'pix', 'note' => 'Metade no ato']]],
            ['id' => 24, 'number' => 'CC-0024', 'clientId' => 7, 'monthsAgo' => 0, 'day' => 28, 'termDays' => 30,
                'items' => [self::s('emailMkt')], 'discount' => 0, 'discountKind' => 'valor', 'status' => 'rascunho',
                'notes' => 'Retomada da campanha adiada em CC-0007.', 'recurringId' => null, 'payments' => []],
        ];
    }

    /** @var list<array<string,mixed>>|null */
    private static ?array $invoicesCache = null;

    /** 24 faturas. @return list<array<string,mixed>> */
    public static function invoices(): array
    {
        if (self::$invoicesCache !== null) {
            return self::$invoicesCache;
        }

        $paymentSeq = 0;
        $out = [];
        foreach (self::invoiceSeeds() as $seed) {
            $issuedAt = self::at($seed['monthsAgo'], $seed['day']);
            $total = self::invoiceTotal([
                'items' => $seed['items'],
                'discount' => $seed['discount'],
                'discountKind' => $seed['discountKind'],
            ]);

            $fractionSum = 0.0;
            foreach ($seed['payments'] as $p) {
                $fractionSum += $p['fraction'];
            }
            $fullyPaid = self::round2($fractionSum) === 1.0;

            $allocated = 0.0;
            $payments = [];
            $count = count($seed['payments']);
            foreach ($seed['payments'] as $index => $p) {
                $isLast = $index === $count - 1;
                $amount = ($isLast && $fullyPaid)
                    ? self::round2($total - $allocated)
                    : self::round2($total * $p['fraction']);
                $allocated = self::round2($allocated + $amount);
                $payments[] = [
                    'id' => ++$paymentSeq,
                    'at' => self::at($p['monthsAgo'], $p['day'], 15),
                    'amount' => $amount,
                    'method' => $p['method'],
                    'note' => $p['note'] ?? '',
                ];
            }

            $out[] = [
                'id' => $seed['id'],
                'number' => $seed['number'],
                'clientId' => $seed['clientId'],
                'issuedAt' => $issuedAt,
                'dueAt' => self::addDays($issuedAt, $seed['termDays']),
                'items' => $seed['items'],
                'discount' => $seed['discount'],
                'discountKind' => $seed['discountKind'],
                'status' => $seed['status'],
                'payments' => $payments,
                'notes' => $seed['notes'],
                'terms' => $seed['termDays'] >= 30 ? self::TERMS_30 : self::TERMS_15,
                'recurringId' => $seed['recurringId'],
            ];
        }

        return self::$invoicesCache = $out;
    }

    /** 6 orçamentos. @return list<array<string,mixed>> */
    public static function quotes(): array
    {
        return [
            [
                'id' => 1, 'number' => 'ORC-0001', 'clientId' => 8,
                'issuedAt' => self::at(2, 12), 'validUntil' => self::at(1, 12),
                'items' => [self::s('site'), self::s('seo')],
                'discount' => 500, 'discountKind' => 'valor', 'status' => 'aceito',
                'notes' => 'Aprovado por e-mail; virou a fatura CC-0020.',
            ],
            [
                'id' => 2, 'number' => 'ORC-0002', 'clientId' => 4,
                'issuedAt' => self::at(1, 14), 'validUntil' => self::at(0, 14),
                'items' => [self::s('agendamento'), self::s('treinamento', 8)],
                'discount' => 0, 'discountKind' => 'valor', 'status' => 'recusado',
                'notes' => 'Cliente optou por manter o sistema atual neste ano.',
            ],
            [
                'id' => 3, 'number' => 'ORC-0003', 'clientId' => 6,
                'issuedAt' => self::at(2, 26), 'validUntil' => self::at(1, 26),
                'items' => [self::s('rede'), self::s('suporte', 10)],
                'discount' => 0, 'discountKind' => 'valor', 'status' => 'expirado',
                'notes' => 'Prazo de validade venceu sem retorno do setor de compras.',
            ],
            [
                'id' => 4, 'number' => 'ORC-0004', 'clientId' => 10,
                'issuedAt' => self::at(0, 6), 'validUntil' => self::addDays(self::at(0, 6), 20),
                'items' => [self::s('identidade'), self::s('foto', 3)],
                'discount' => 8, 'discountKind' => 'percentual', 'status' => 'enviado',
                'notes' => 'Rebranding da academia com ensaio nas duas unidades.',
            ],
            [
                'id' => 5, 'number' => 'ORC-0005', 'clientId' => 2,
                'issuedAt' => self::at(0, 12), 'validUntil' => self::addDays(self::at(0, 12), 15),
                'items' => [self::s('erp'), self::s('treinamento', 6)],
                'discount' => 0, 'discountKind' => 'valor', 'status' => 'enviado',
                'notes' => 'Integração do prontuário com o financeiro.',
            ],
            [
                'id' => 6, 'number' => 'ORC-0006', 'clientId' => 7,
                'issuedAt' => self::at(0, 18), 'validUntil' => self::addDays(self::at(0, 18), 30),
                'items' => [self::s('emailMkt'), self::s('trafego')],
                'discount' => 0, 'discountKind' => 'valor', 'status' => 'rascunho',
                'notes' => 'Falta confirmar a verba de mídia com o cliente.',
            ],
        ];
    }

    /** 4 assinaturas recorrentes. @return list<array<string,mixed>> */
    public static function recurrings(): array
    {
        $now = self::iso(self::now());

        return [
            [
                'id' => 1, 'clientId' => 2, 'items' => [self::s('manutencao')],
                'cycle' => 'mensal', 'nextIssueAt' => self::addDays($now, 12),
                'active' => true, 'generatedInvoiceIds' => [2, 5, 13, 19, 21],
            ],
            [
                'id' => 2, 'clientId' => 9, 'items' => [self::s('suporte', 6), self::s('hospedagem', 3)],
                'cycle' => 'mensal', 'nextIssueAt' => self::addDays($now, 21),
                'active' => true, 'generatedInvoiceIds' => [22],
            ],
            [
                'id' => 3, 'clientId' => 3, 'items' => [self::s('fiscal')],
                'cycle' => 'trimestral', 'nextIssueAt' => self::addDays($now, 38),
                'active' => true, 'generatedInvoiceIds' => [12],
            ],
            [
                'id' => 4, 'clientId' => 4, 'items' => [self::s('licenca', 5), self::s('hospedagem', 12)],
                'cycle' => 'anual', 'nextIssueAt' => self::addDays($now, 320),
                'active' => false, 'generatedInvoiceIds' => [17],
            ],
        ];
    }

    /** 30 despesas — fixas de todo mês + duas variáveis. @return list<array<string,mixed>> */
    public static function expenses(): array
    {
        $seeds = [
            [5, 3, 'Aluguel do escritório', 'escritorio', 1450, true, 'recibo-aluguel-01.pdf', 'Imobiliária Central'],
            [5, 5, 'Pró-labore dos sócios', 'pessoal', 3200, true, 'folha-01.pdf', 'Folha interna'],
            [5, 11, 'Honorários da contabilidade', 'servicos', 780, true, 'nfse-3120.pdf', 'Contábil Nova Era'],
            [5, 19, 'DAS — Simples Nacional', 'impostos', 512.4, false, 'das-competencia.pdf', 'Receita Federal'],
            [5, 26, 'Assinatura da suíte de design', 'software', 289.9, true, 'nf-adobe-4471.pdf', 'Adobe do Brasil'],

            [4, 3, 'Aluguel do escritório', 'escritorio', 1450, true, 'recibo-aluguel-02.pdf', 'Imobiliária Central'],
            [4, 5, 'Pró-labore dos sócios', 'pessoal', 3200, true, 'folha-02.pdf', 'Folha interna'],
            [4, 7, 'Anúncios Google Ads', 'marketing', 680, true, 'nf-google-8812.pdf', 'Google Brasil'],
            [4, 18, 'DAS — Simples Nacional', 'impostos', 586.2, false, 'das-competencia.pdf', 'Receita Federal'],
            [4, 24, 'Internet dedicada 300 Mbps', 'escritorio', 349, true, 'fatura-vivo.pdf', 'Vivo Empresas'],

            [3, 3, 'Aluguel do escritório', 'escritorio', 1450, true, 'recibo-aluguel-03.pdf', 'Imobiliária Central'],
            [3, 5, 'Pró-labore dos sócios', 'pessoal', 3200, true, 'folha-03.pdf', 'Folha interna'],
            [3, 15, 'Servidores e CDN', 'software', 742.5, true, 'invoice-aws.pdf', 'Amazon Web Services'],
            [3, 21, 'DAS — Simples Nacional', 'impostos', 604.15, false, 'das-competencia.pdf', 'Receita Federal'],
            [3, 27, 'Combustível e pedágio (visitas técnicas)', 'transporte', 486.3, true, null, 'Posto Ipiranga'],

            [2, 3, 'Aluguel do escritório', 'escritorio', 1450, true, 'recibo-aluguel-04.pdf', 'Imobiliária Central'],
            [2, 5, 'Pró-labore dos sócios', 'pessoal', 3200, true, 'folha-04.pdf', 'Folha interna'],
            [2, 8, 'Anúncios Meta Ads', 'marketing', 520, true, 'nf-meta-2210.pdf', 'Meta Platforms'],
            [2, 17, 'Freelancer de conteúdo', 'servicos', 900, true, 'rpa-0182.pdf', 'Marina Toledo ME'],
            [2, 24, 'DAS — Simples Nacional', 'impostos', 496.8, false, 'das-competencia.pdf', 'Receita Federal'],

            [1, 3, 'Aluguel do escritório', 'escritorio', 1450, true, 'recibo-aluguel-05.pdf', 'Imobiliária Central'],
            [1, 5, 'Pró-labore dos sócios', 'pessoal', 3200, true, 'folha-05.pdf', 'Folha interna'],
            [1, 13, 'Notebook para o time de suporte', 'equipamento', 4290, true, 'nf-9921.pdf', 'Kabum Empresas'],
            [1, 20, 'Uber e táxi (reuniões)', 'transporte', 312.75, false, null, 'Uber do Brasil'],
            [1, 23, 'DAS — Simples Nacional', 'impostos', 533.5, false, 'das-competencia.pdf', 'Receita Federal'],

            [0, 2, 'Aluguel do escritório', 'escritorio', 1450, true, 'recibo-aluguel-06.pdf', 'Imobiliária Central'],
            [0, 4, 'Pró-labore dos sócios', 'pessoal', 3200, true, 'folha-06.pdf', 'Folha interna'],
            [0, 5, 'Assinatura da suíte de design', 'software', 289.9, true, 'nf-adobe-4790.pdf', 'Adobe do Brasil'],
            [0, 6, 'DAS — Simples Nacional', 'impostos', 574.3, false, 'das-competencia.pdf', 'Receita Federal'],
            [0, 8, 'Café, água e material de copa', 'escritorio', 268.4, false, null, 'Atacadão Distribuição'],
        ];

        $out = [];
        foreach ($seeds as $index => [$monthsAgo, $day, $description, $category, $amount, $deductible, $receipt, $supplier]) {
            $out[] = [
                'id' => $index + 1,
                'at' => self::at($monthsAgo, $day, 11),
                'description' => $description,
                'category' => $category,
                'amount' => $amount,
                'deductible' => $deductible,
                'receipt' => $receipt,
                'supplier' => $supplier,
            ];
        }

        return $out;
    }

    /* ── Conteúdo do site público ─────────────────────────────────────────── */

    /** @return list<array<string,mixed>> */
    public static function plans(): array
    {
        return [
            [
                'key' => 'solo', 'price' => 39, 'invoices' => '20', 'featured' => false,
                'featureKeys' => ['invoices', 'clients', 'quotes', 'export'],
            ],
            [
                'key' => 'pro', 'price' => 89, 'invoices' => '200', 'featured' => true,
                'featureKeys' => ['invoices', 'clients', 'quotes', 'recurring', 'expenses', 'reports', 'export'],
            ],
            [
                'key' => 'empresa', 'price' => 189, 'invoices' => '∞', 'featured' => false,
                'featureKeys' => ['invoices', 'clients', 'quotes', 'recurring', 'expenses', 'reports', 'multiUser', 'api', 'support'],
            ],
        ];
    }

    /** @return list<string> */
    public static function featureKeys(): array
    {
        return ['invoices', 'recurring', 'expenses', 'reports', 'taxes', 'reconciliation'];
    }

    /** @return list<string> */
    public static function faqKeys(): array
    {
        return ['nfe', 'migrate', 'cancel', 'accountant', 'security', 'trial'];
    }

    /** @return list<array{key:string,seed:string,image:string}> */
    public static function team(): array
    {
        $rows = [
            ['key' => 'ana', 'seed' => 'ana-financeiro'],
            ['key' => 'rafael', 'seed' => 'rafael-produto'],
            ['key' => 'juliana', 'seed' => 'juliana-contabil'],
            ['key' => 'marcos', 'seed' => 'marcos-suporte'],
        ];

        return array_map(
            fn ($m) => $m + ['image' => self::image($m['seed'], 200, 200)],
            $rows
        );
    }

    /** @return list<string> */
    public static function timelineKeys(): array
    {
        return ['founded', 'firstThousand', 'recurring', 'today'];
    }

    /** Ícones dos recursos (compartilhado entre home e /recursos). */
    public static function featureIcons(): array
    {
        return [
            'invoices' => 'receipt',
            'recurring' => 'refresh-cw',
            'expenses' => 'banknote',
            'reports' => 'bar-chart',
            'taxes' => 'percent',
            'reconciliation' => 'check-circle',
        ];
    }
}
