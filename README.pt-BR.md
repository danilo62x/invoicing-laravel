# Faturamento & Financeiro / Laravel

[Read in English](./README.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Free](https://img.shields.io/badge/price-free-brightgreen)

Faturamento para prestador de serviço em Laravel 11 + Tailwind: site público e financeiro com visão geral (a receber, vencido, recebido no mês, despesas), faturas com documento imprimível e pagamentos parciais, orçamentos que viram fatura, assinaturas recorrentes por ciclo, clientes com dados fiscais e extrato, despesas por categoria e relatórios com DRE simplificada e impostos estimados. Os números fecham por construção e "vencida" é derivado da data, não gravado. i18n pt-BR/en/es, PWA, dark mode.

## Destaques

- Fatura imprimível com pagamento parcial
- Orçamento que vira fatura
- Assinaturas recorrentes por ciclo
- DRE simplificada e impostos estimados
- i18n pt-BR/en/es, PWA, dark mode

## Telas em destaque

- Visão geral: A receber e vencido
- Fatura: Documento e pagamentos
- Recorrentes: Ciclo e próxima emissão
- Relatórios: DRE e impostos

## Stack

- Laravel 11
- PHP 8.2+
- Blade
- Alpine.js
- Tailwind CSS v4
- ApexCharts
- Vite

## Requisitos

- PHP 8.2 ou mais novo, com Composer
- Node.js 20 ou mais novo, com npm

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan serve
```

Não precisa de banco de dados: os dados de exemplo ficam em classes PHP e o login é simulado por middleware.

Durante o desenvolvimento, use `npm run dev` no lugar de `npm run build` para ter hot reload dos assets.

Conta de demonstração:

- `financeiro@contacerta.com` / `demo123`

## Estrutura do projeto

```
app/
├── Http/  Controllers, Middleware
├── Models/
├── Providers/
├── Support/
resources/  css/, js/, views/
routes/  console.php, web.php
```

## Outras tecnologias

Este template também existe em outras 4 tecnologias, com as mesmas telas e a mesma identidade visual. Todas são gratuitas:

- React 19: https://github.com/danilo62x/invoicing-react
- Vue 3: https://github.com/danilo62x/invoicing-vue3
- Angular 19: https://github.com/danilo62x/invoicing-angular
- HTML estático: https://github.com/danilo62x/invoicing-html

Mais templates gratuitos (painéis admin, sistemas por segmento e apps Flutter): https://github.com/danilo62x?tab=repositories

## Licença

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
