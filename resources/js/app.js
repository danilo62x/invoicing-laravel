import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import i18n, {
  LANGUAGES,
  formatCurrency,
  formatCompact,
  formatDate,
  formatDateTime,
  formatTime,
  formatNumber,
} from './i18n.js';
import './pwa.js';

window.Alpine = Alpine;
Alpine.plugin(collapse);

// ─── localStorage helpers (mirror zustand persist) ──────────────────────────
function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return fallback;
    const parsed = JSON.parse(raw);
    // zustand persist wraps state in { state, version }
    return parsed && parsed.state ? parsed.state : parsed;
  } catch (_) {
    return fallback;
  }
}
function save(key, state) {
  try {
    localStorage.setItem(key, JSON.stringify({ state, version: 0 }));
  } catch (_) {}
}

const IV = window.IV || {};

/* ═══════════════════════════════════════════════════════════════════════════
   Núcleo de cálculo — port de invoicing/react src/data/query.ts.
   Toda a interface (lista, documento, KPIs, relatórios) passa por aqui.

   • total do item  = quantity × unitPrice × (1 + taxRate/100)
   • bruto          = Σ total dos itens  ( = subtotal + impostos )
   • desconto       = valor fixo, ou percentual aplicado sobre o BRUTO
   • total          = bruto − desconto   (nunca negativo)
   • saldo          = total − Σ pagamentos  (nunca negativo)
   ══════════════════════════════════════════════════════════════════════════ */

const round2 = (value) => Math.round((value + Number.EPSILON) * 100) / 100;

const lineTotal = (item) => round2(item.quantity * item.unitPrice * (1 + item.taxRate / 100));
const lineBase = (item) => round2(item.quantity * item.unitPrice);
const lineTax = (item) => round2((item.quantity * item.unitPrice * item.taxRate) / 100);

const invoiceSubtotal = (doc) =>
  round2((doc.items || []).reduce((sum, item) => sum + item.quantity * item.unitPrice, 0));

const invoiceTax = (doc) =>
  round2(
    (doc.items || []).reduce((sum, item) => sum + (item.quantity * item.unitPrice * item.taxRate) / 100, 0)
  );

const invoiceGross = (doc) => round2(invoiceSubtotal(doc) + invoiceTax(doc));

function invoiceDiscountValue(doc) {
  const gross = invoiceGross(doc);
  const raw = doc.discountKind === 'percentual' ? (gross * doc.discount) / 100 : doc.discount;
  return round2(Math.min(Math.max(raw || 0, 0), gross));
}

const invoiceTotal = (doc) => round2(Math.max(invoiceGross(doc) - invoiceDiscountValue(doc), 0));
const invoicePaid = (invoice) => round2((invoice.payments || []).reduce((sum, p) => sum + p.amount, 0));
const invoiceBalance = (invoice) => round2(Math.max(invoiceTotal(invoice) - invoicePaid(invoice), 0));

function invoicePaidPercent(invoice) {
  const total = invoiceTotal(invoice);
  if (total <= 0) return 0;
  return Math.min(100, Math.round((invoicePaid(invoice) / total) * 100));
}

const isPartiallyPaid = (invoice) => invoice.payments.length > 0 && invoiceBalance(invoice) > 0;

// ── Vencimento (derivado, nunca gravado) ────────────────────────────────────
const isOverdue = (invoice, ref = new Date()) =>
  invoice.status === 'enviada' && new Date(invoice.dueAt).getTime() < ref.getTime();

const effectiveStatus = (invoice, ref = new Date()) =>
  isOverdue(invoice, ref) ? 'vencida' : invoice.status;

function daysOverdue(invoice, ref = new Date()) {
  if (!isOverdue(invoice, ref)) return 0;
  return Math.max(1, Math.floor((ref.getTime() - new Date(invoice.dueAt).getTime()) / 86400000));
}

const daysUntilDue = (invoice, ref = new Date()) =>
  Math.ceil((new Date(invoice.dueAt).getTime() - ref.getTime()) / 86400000);

const upcomingDue = (invoices, days = 15, ref = new Date()) =>
  invoices
    .filter((inv) => inv.status === 'enviada' && !isOverdue(inv, ref) && daysUntilDue(inv, ref) <= days)
    .sort((a, b) => new Date(a.dueAt).getTime() - new Date(b.dueAt).getTime());

// ── Totais de carteira ──────────────────────────────────────────────────────
const receivable = (invoices) =>
  round2(invoices.filter((inv) => inv.status === 'enviada').reduce((s, inv) => s + invoiceBalance(inv), 0));

const overdueTotal = (invoices, ref = new Date()) =>
  round2(invoices.filter((inv) => isOverdue(inv, ref)).reduce((s, inv) => s + invoiceBalance(inv), 0));

function monthKey(date) {
  const d = typeof date === 'string' ? new Date(date) : date;
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
}

function receivedInMonth(invoices, year, month) {
  const key = `${year}-${String(month + 1).padStart(2, '0')}`;
  return round2(
    invoices.reduce(
      (sum, inv) => sum + inv.payments.filter((p) => monthKey(p.at) === key).reduce((s, p) => s + p.amount, 0),
      0
    )
  );
}

function expensesInMonth(expenses, year, month) {
  const key = `${year}-${String(month + 1).padStart(2, '0')}`;
  return round2(expenses.filter((e) => monthKey(e.at) === key).reduce((sum, e) => sum + e.amount, 0));
}

function projectedBalance(invoices, expenses, ref = new Date()) {
  const received = receivedInMonth(invoices, ref.getFullYear(), ref.getMonth());
  const spent = expensesInMonth(expenses, ref.getFullYear(), ref.getMonth());
  return round2(received + receivable(invoices) - spent);
}

// ── Séries e agrupamentos ───────────────────────────────────────────────────
const MONTH_FORMAT = { 'pt-BR': 'pt-BR', en: 'en-US', es: 'es-ES' };

function monthLabel(date, lang) {
  const locale = MONTH_FORMAT[lang] || 'pt-BR';
  const month = new Intl.DateTimeFormat(locale, { month: 'short' }).format(date).replace('.', '');
  return `${month}/${String(date.getFullYear()).slice(2)}`;
}

function revenueByMonth(invoices, expenses, months = 6, lang = 'pt-BR', ref = new Date()) {
  const points = [];
  for (let i = months - 1; i >= 0; i--) {
    const d = new Date(ref.getFullYear(), ref.getMonth() - i, 1);
    const revenue = receivedInMonth(invoices, d.getFullYear(), d.getMonth());
    const spent = expensesInMonth(expenses, d.getFullYear(), d.getMonth());
    points.push({
      key: monthKey(d),
      label: monthLabel(d, lang),
      revenue,
      expenses: spent,
      net: round2(revenue - spent),
    });
  }
  return points;
}

function inRange(iso, range) {
  if (!range) return true;
  const t = new Date(iso).getTime();
  if (range.from && t < new Date(range.from).getTime()) return false;
  if (range.to && t > new Date(range.to).getTime()) return false;
  return true;
}

const billable = (invoices, range) =>
  invoices.filter(
    (inv) => inv.status !== 'rascunho' && inv.status !== 'cancelada' && inRange(inv.issuedAt, range)
  );

function revenueByClient(invoices, clients, range) {
  const rows = new Map();
  for (const inv of billable(invoices, range)) {
    const row = rows.get(inv.clientId) || { amount: 0, invoices: 0 };
    row.amount += invoiceTotal(inv);
    row.invoices += 1;
    rows.set(inv.clientId, row);
  }
  const total = [...rows.values()].reduce((sum, r) => sum + r.amount, 0);
  return [...rows.entries()]
    .map(([clientId, row]) => ({
      clientId,
      name: (clients.find((c) => c.id === clientId) || {}).name || '—',
      amount: round2(row.amount),
      share: total > 0 ? Math.round((row.amount / total) * 100) : 0,
      invoices: row.invoices,
    }))
    .sort((a, b) => b.amount - a.amount);
}

function revenueByService(invoices, range) {
  const rows = new Map();
  for (const inv of billable(invoices, range)) {
    for (const item of inv.items) {
      const key = item.description.trim();
      const row = rows.get(key) || { amount: 0, quantity: 0 };
      row.amount += lineTotal(item);
      row.quantity += item.quantity;
      rows.set(key, row);
    }
  }
  const total = [...rows.values()].reduce((sum, r) => sum + r.amount, 0);
  return [...rows.entries()]
    .map(([description, row]) => ({
      description,
      amount: round2(row.amount),
      quantity: round2(row.quantity),
      share: total > 0 ? Math.round((row.amount / total) * 100) : 0,
    }))
    .sort((a, b) => b.amount - a.amount);
}

function expensesByCategory(expenses, range) {
  const rows = new Map();
  for (const e of expenses) {
    if (!inRange(e.at, range)) continue;
    const row = rows.get(e.category) || { amount: 0, count: 0 };
    row.amount += e.amount;
    row.count += 1;
    rows.set(e.category, row);
  }
  const total = [...rows.values()].reduce((sum, r) => sum + r.amount, 0);
  return [...rows.entries()]
    .map(([category, row]) => ({
      category,
      amount: round2(row.amount),
      share: total > 0 ? Math.round((row.amount / total) * 100) : 0,
      count: row.count,
    }))
    .sort((a, b) => b.amount - a.amount);
}

function simplifiedIncomeStatement(invoices, expenses, range) {
  const rows = billable(invoices, range);
  const revenue = round2(rows.reduce((sum, inv) => sum + invoiceTotal(inv), 0));
  const taxes = round2(rows.reduce((sum, inv) => sum + invoiceTax(inv), 0));

  const period = expenses.filter((e) => inRange(e.at, range));
  const deductibleExpenses = round2(period.filter((e) => e.deductible).reduce((s, e) => s + e.amount, 0));
  const nonDeductibleExpenses = round2(period.filter((e) => !e.deductible).reduce((s, e) => s + e.amount, 0));
  const totalExpenses = round2(deductibleExpenses + nonDeductibleExpenses);

  const grossProfit = round2(revenue - taxes);
  const netProfit = round2(grossProfit - totalExpenses);

  return {
    revenue,
    taxes,
    deductibleExpenses,
    nonDeductibleExpenses,
    totalExpenses,
    grossProfit,
    netProfit,
    margin: revenue > 0 ? round2((netProfit / revenue) * 100) : 0,
  };
}

function estimatedTaxes(invoices, range, simplesRate = 6) {
  const rows = billable(invoices, range);
  const base = round2(rows.reduce((sum, inv) => sum + invoiceTotal(inv), 0));
  const itemTaxes = round2(rows.reduce((sum, inv) => sum + invoiceTax(inv), 0));
  const simples = round2((base * simplesRate) / 100);
  return { base, itemTaxes, simples, simplesRate, total: round2(itemTaxes + simples) };
}

// ── Numeração ───────────────────────────────────────────────────────────────
const nextInvoiceNumber = (profile) =>
  `${profile.invoicePrefix}${String(profile.nextNumber).padStart(4, '0')}`;

const nextQuoteNumber = (profile, quotes) =>
  `${profile.invoicePrefix.replace(/^[A-Z]+/, 'ORC')}${String(quotes.length + 1).padStart(4, '0')}`;

// ── Datas e ciclos ──────────────────────────────────────────────────────────
function addDays(iso, days) {
  const d = new Date(iso);
  d.setDate(d.getDate() + days);
  return d.toISOString();
}

const CYCLE_MONTHS = { mensal: 1, trimestral: 3, semestral: 6, anual: 12 };
const CYCLES = ['mensal', 'trimestral', 'semestral', 'anual'];

function advanceCycle(iso, cycle) {
  const d = new Date(iso);
  d.setMonth(d.getMonth() + CYCLE_MONTHS[cycle]);
  return d.toISOString();
}

function recurringAnnualValue(items, cycle) {
  const perCycle = items.reduce((sum, item) => sum + lineTotal(item), 0);
  return round2((perCycle * 12) / CYCLE_MONTHS[cycle]);
}

const monthlyRecurringRevenue = (items, cycle) => round2(recurringAnnualValue(items, cycle) / 12);

// ── Filtros de lista ────────────────────────────────────────────────────────
function filterInvoices(invoices, clients, filter, ref = new Date()) {
  const term = (filter.search || '').trim().toLowerCase();
  return invoices.filter((inv) => {
    if (filter.status && filter.status !== 'todas' && effectiveStatus(inv, ref) !== filter.status) return false;
    if (filter.clientId && filter.clientId !== 'todos' && inv.clientId !== filter.clientId) return false;
    if (filter.from && new Date(inv.issuedAt).getTime() < new Date(filter.from).getTime()) return false;
    if (filter.to && new Date(inv.issuedAt).getTime() > new Date(filter.to).getTime()) return false;
    if (term) {
      const client = clients.find((c) => c.id === inv.clientId);
      const haystack = [inv.number, (client && client.name) || '', (client && client.legalName) || '', inv.notes]
        .join(' ')
        .toLowerCase();
      if (!haystack.includes(term)) return false;
    }
    return true;
  });
}

function clientStatement(invoices, clientId, ref = new Date()) {
  const rows = invoices
    .filter((inv) => inv.clientId === clientId)
    .sort((a, b) => new Date(b.issuedAt).getTime() - new Date(a.issuedAt).getTime());
  const billedRows = rows.filter((inv) => inv.status !== 'rascunho' && inv.status !== 'cancelada');
  return {
    invoices: rows,
    billed: round2(billedRows.reduce((sum, inv) => sum + invoiceTotal(inv), 0)),
    received: round2(rows.reduce((sum, inv) => sum + invoicePaid(inv), 0)),
    open: round2(rows.filter((i) => i.status === 'enviada').reduce((s, i) => s + invoiceBalance(i), 0)),
    overdue: round2(rows.filter((i) => isOverdue(i, ref)).reduce((s, i) => s + invoiceBalance(i), 0)),
  };
}

function invoiceStatusCounts(invoices, ref = new Date()) {
  const counts = { rascunho: 0, enviada: 0, paga: 0, vencida: 0, cancelada: 0 };
  for (const inv of invoices) counts[effectiveStatus(inv, ref)] += 1;
  return counts;
}

// ── Paginação ───────────────────────────────────────────────────────────────
const paginate = (list, page, perPage) => list.slice((page - 1) * perPage, (page - 1) * perPage + perPage);
const pageCount = (total, perPage) => Math.max(1, Math.ceil(total / perPage));

/* ─── i18n magics ────────────────────────────────────────────────────────────
   Toca o `ui.lang` reativo dentro de cada magic para que x-text/x-bind rodem
   de novo quando o idioma muda. */
Alpine.magic('t', () => (key, params) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return i18n.t(key, params);
});
Alpine.magic('currency', () => (value) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatCurrency(value, i18n.lang);
});
Alpine.magic('compact', () => (value) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatCompact(value, i18n.lang);
});
Alpine.magic('date', () => (iso) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatDate(iso, i18n.lang);
});
Alpine.magic('datetime', () => (iso) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatDateTime(iso, i18n.lang);
});
Alpine.magic('time', () => (iso) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatTime(iso, i18n.lang);
});
Alpine.magic('number', () => (value) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return formatNumber(value, i18n.lang);
});
Alpine.magic('lang', () => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  return i18n.lang;
});
// Conveniência: chama qualquer window.ivHelpers reativo ao idioma.
Alpine.magic('ivH', () => (name, ...args) => {
  if (Alpine.store('ui')) Alpine.store('ui').lang;
  const fn = window.ivHelpers && window.ivHelpers[name];
  return typeof fn === 'function' ? fn(...args) : undefined;
});

/* ─── UI store — key: iv-ui (tema, sidebar, toasts, cookies) ──────────────── */
let toastId = 0;
const savedUi = load('iv-ui', {});
Alpine.store('ui', {
  darkMode: savedUi.darkMode ?? false,
  sidebarCollapsed: savedUi.sidebarCollapsed ?? false,
  sidebarMobileOpen: false,
  toasts: [],
  cookiesAccepted: savedUi.cookiesAccepted ?? false,
  showCookieBanner: false,
  lang: i18n.lang,

  init() {
    this.applyTheme();
    Alpine.effect(() => {
      this.darkMode;
      this.sidebarCollapsed;
      this.cookiesAccepted;
      this.applyTheme();
      save('iv-ui', {
        darkMode: this.darkMode,
        sidebarCollapsed: this.sidebarCollapsed,
        cookiesAccepted: this.cookiesAccepted,
      });
    });
    document.addEventListener('i18n:changed', (e) => {
      this.lang = e.detail.lang;
    });
    if (!this.cookiesAccepted) {
      setTimeout(() => this.openCookieBanner(), 800);
    }
  },
  applyTheme() {
    const root = document.documentElement;
    if (this.darkMode) root.classList.add('dark');
    else root.classList.remove('dark');
  },
  toggleDarkMode() {
    this.darkMode = !this.darkMode;
  },
  setDarkMode(v) {
    this.darkMode = v;
  },
  toggleSidebar() {
    this.sidebarCollapsed = !this.sidebarCollapsed;
  },
  toggleSidebarMobile(v) {
    this.sidebarMobileOpen = v !== undefined ? v : !this.sidebarMobileOpen;
  },
  setLang(lang) {
    i18n.setLang(lang);
    this.lang = lang;
  },
  get languages() {
    return LANGUAGES;
  },
  get currentLanguage() {
    return LANGUAGES.find((l) => l.code === this.lang) || LANGUAGES[0];
  },

  notify(message, type = 'info', duration = 4000) {
    const id = ++toastId;
    this.toasts.push({ id, message, type, duration });
    setTimeout(() => this.dismissToast(id), duration);
  },
  notifySuccess(m) {
    this.notify(m, 'success');
  },
  notifyError(m) {
    this.notify(m, 'error');
  },
  notifyWarning(m) {
    this.notify(m, 'warning');
  },
  dismissToast(id) {
    const i = this.toasts.findIndex((t) => t.id === id);
    if (i !== -1) this.toasts.splice(i, 1);
  },
  acceptCookies() {
    this.cookiesAccepted = true;
    this.showCookieBanner = false;
  },
  declineCookies() {
    this.cookiesAccepted = false;
    this.showCookieBanner = false;
  },
  openCookieBanner() {
    this.showCookieBanner = true;
  },
  closeCookieBanner() {
    this.showCookieBanner = false;
  },
});

/* ─── Auth store — key: iv-auth (demo financeiro@contacerta.com / demo123) ── */
export const DEMO_CREDENTIALS = { email: 'financeiro@contacerta.com', password: 'demo123' };

Alpine.store('auth', {
  user: load('iv-auth', { user: null }).user ?? null,

  init() {
    if (IV.user && !this.user) {
      this.user = IV.user;
    }
    Alpine.effect(() => {
      this.user;
      save('iv-auth', { user: this.user });
    });
  },
  get isAuthenticated() {
    return this.user !== null;
  },
  setUser(user) {
    this.user = user;
  },
  logout() {
    this.user = null;
  },
  updateProfile(patch) {
    if (!this.user) return;
    this.user = { ...this.user, ...patch };
  },
});

/* ─── Billing store — key: iv-data ────────────────────────────────────────────
   Espelha invoicing/react stores/billing.ts: company / clients / invoices /
   quotes / recurrings / expenses com as mesmas ações. */
const nextId = (rows) => (rows.length ? Math.max(...rows.map((r) => r.id)) + 1 : 1);

const seedData = () => ({
  company: { ...(IV.company || {}) },
  clients: (IV.clients || []).map((c) => ({ ...c })),
  invoices: (IV.invoices || []).map((i) => ({
    ...i,
    items: i.items.map((it) => ({ ...it })),
    payments: i.payments.map((p) => ({ ...p })),
  })),
  quotes: (IV.quotes || []).map((q) => ({ ...q, items: q.items.map((it) => ({ ...it })) })),
  recurrings: (IV.recurrings || []).map((r) => ({
    ...r,
    items: r.items.map((it) => ({ ...it })),
    generatedInvoiceIds: [...r.generatedInvoiceIds],
  })),
  expenses: (IV.expenses || []).map((e) => ({ ...e })),
});

const savedData = load('iv-data', {});
const initial = seedData();

Alpine.store('iv', {
  company: savedData.company ?? initial.company,
  clients: savedData.clients ?? initial.clients,
  invoices: savedData.invoices ?? initial.invoices,
  quotes: savedData.quotes ?? initial.quotes,
  recurrings: savedData.recurrings ?? initial.recurrings,
  expenses: savedData.expenses ?? initial.expenses,

  init() {
    Alpine.effect(() => {
      this.clients.length;
      this.invoices.length;
      this.quotes.length;
      this.recurrings.length;
      this.expenses.length;
      this.company.nextNumber;
      this.revision;
      save('iv-data', {
        company: this.company,
        clients: this.clients,
        invoices: this.invoices,
        quotes: this.quotes,
        recurrings: this.recurrings,
        expenses: this.expenses,
      });
    });
  },

  /** Contador tocado por toda mutação in-place, para o efeito de persistência. */
  revision: 0,
  touch() {
    this.revision++;
  },

  // ── Empresa ──────────────────────────────────────────────────────────────
  updateCompany(patch) {
    this.company = { ...this.company, ...patch };
    this.touch();
  },

  // ── Clientes ─────────────────────────────────────────────────────────────
  clientById(id) {
    return this.clients.find((c) => c.id === id) || null;
  },
  clientName(id) {
    const c = this.clientById(id);
    return c ? c.name : '—';
  },
  addClient(data) {
    const client = { ...data, id: nextId(this.clients) };
    this.clients.push(client);
    return client;
  },
  updateClient(id, patch) {
    const c = this.clients.find((x) => x.id === id);
    if (c) Object.assign(c, patch);
    this.touch();
  },
  removeClient(id) {
    const i = this.clients.findIndex((x) => x.id === id);
    if (i !== -1) this.clients.splice(i, 1);
  },

  // ── Faturas ──────────────────────────────────────────────────────────────
  invoiceById(id) {
    return this.invoices.find((i) => i.id === id) || null;
  },
  addInvoice(data) {
    const invoice = {
      status: 'rascunho',
      payments: [],
      ...data,
      id: nextId(this.invoices),
      number: nextInvoiceNumber(this.company),
    };
    this.invoices.unshift(invoice);
    this.company = { ...this.company, nextNumber: this.company.nextNumber + 1 };
    return invoice;
  },
  updateInvoice(id, patch) {
    const inv = this.invoices.find((i) => i.id === id);
    if (inv) Object.assign(inv, patch);
    this.touch();
  },
  removeInvoice(id) {
    const i = this.invoices.findIndex((x) => x.id === id);
    if (i !== -1) this.invoices.splice(i, 1);
  },
  sendInvoice(id) {
    const inv = this.invoices.find((i) => i.id === id);
    if (inv && inv.status === 'rascunho') inv.status = 'enviada';
    this.touch();
  },
  cancelInvoice(id) {
    const inv = this.invoices.find((i) => i.id === id);
    if (inv) inv.status = 'cancelada';
    this.touch();
  },
  duplicateInvoice(id) {
    const source = this.invoices.find((i) => i.id === id);
    if (!source) return null;
    const issuedAt = new Date().toISOString();
    const client = this.clientById(source.clientId);
    const copy = {
      ...source,
      id: nextId(this.invoices),
      number: nextInvoiceNumber(this.company),
      issuedAt,
      dueAt: addDays(issuedAt, client ? client.paymentTermDays : this.company.defaultTermDays),
      status: 'rascunho',
      payments: [],
      items: source.items.map((it) => ({ ...it })),
      recurringId: null,
    };
    this.invoices.unshift(copy);
    this.company = { ...this.company, nextNumber: this.company.nextNumber + 1 };
    return copy;
  },
  /** Quita o saldo restante e marca como paga. */
  markPaid(id, method = 'pix') {
    const invoice = this.invoices.find((i) => i.id === id);
    if (!invoice) return;
    const balance = invoiceBalance(invoice);
    if (balance > 0) {
      invoice.payments.push({
        id: nextId(invoice.payments),
        at: new Date().toISOString(),
        amount: balance,
        method,
        note: '',
      });
    }
    invoice.status = 'paga';
    this.touch();
  },
  /** Pagamento parcial mantém a fatura enviada; só quita quando cobre o total. */
  registerPayment(id, data) {
    const invoice = this.invoices.find((i) => i.id === id);
    if (!invoice) return;
    invoice.payments.push({ ...data, id: nextId(invoice.payments), amount: round2(data.amount) });
    const paid = round2(invoice.payments.reduce((sum, p) => sum + p.amount, 0));
    invoice.status = paid >= invoiceTotal(invoice) ? 'paga' : 'enviada';
    this.touch();
  },
  removePayment(invoiceId, paymentId) {
    const invoice = this.invoices.find((i) => i.id === invoiceId);
    if (!invoice) return;
    const idx = invoice.payments.findIndex((p) => p.id === paymentId);
    if (idx !== -1) invoice.payments.splice(idx, 1);
    const paid = round2(invoice.payments.reduce((sum, p) => sum + p.amount, 0));
    if (invoice.status !== 'cancelada' && invoice.status !== 'rascunho') {
      invoice.status = paid >= invoiceTotal(invoice) ? 'paga' : 'enviada';
    }
    this.touch();
  },

  // ── Orçamentos ───────────────────────────────────────────────────────────
  quoteById(id) {
    return this.quotes.find((q) => q.id === id) || null;
  },
  addQuote(data) {
    const quote = { ...data, id: nextId(this.quotes), number: nextQuoteNumber(this.company, this.quotes) };
    this.quotes.unshift(quote);
    return quote;
  },
  updateQuote(id, patch) {
    const q = this.quotes.find((x) => x.id === id);
    if (q) Object.assign(q, patch);
    this.touch();
  },
  removeQuote(id) {
    const i = this.quotes.findIndex((x) => x.id === id);
    if (i !== -1) this.quotes.splice(i, 1);
  },
  acceptQuote(id) {
    const q = this.quotes.find((x) => x.id === id);
    if (q) q.status = 'aceito';
    this.touch();
  },
  rejectQuote(id) {
    const q = this.quotes.find((x) => x.id === id);
    if (q) q.status = 'recusado';
    this.touch();
  },
  /** Gera a fatura a partir do orçamento e o marca como aceito. */
  convertQuoteToInvoice(id) {
    const quote = this.quotes.find((q) => q.id === id);
    if (!quote) return null;
    const client = this.clientById(quote.clientId);
    const issuedAt = new Date().toISOString();
    const invoice = {
      id: nextId(this.invoices),
      number: nextInvoiceNumber(this.company),
      clientId: quote.clientId,
      issuedAt,
      dueAt: addDays(issuedAt, client ? client.paymentTermDays : this.company.defaultTermDays),
      items: quote.items.map((it) => ({ ...it })),
      discount: quote.discount,
      discountKind: quote.discountKind,
      status: 'rascunho',
      payments: [],
      notes: quote.notes,
      terms: `Origem: orçamento ${quote.number}.`,
      recurringId: null,
    };
    this.invoices.unshift(invoice);
    quote.status = 'aceito';
    this.company = { ...this.company, nextNumber: this.company.nextNumber + 1 };
    return invoice;
  },

  // ── Recorrentes ──────────────────────────────────────────────────────────
  addRecurring(data) {
    const recurring = { ...data, id: nextId(this.recurrings), generatedInvoiceIds: [] };
    this.recurrings.push(recurring);
    return recurring;
  },
  updateRecurring(id, patch) {
    const r = this.recurrings.find((x) => x.id === id);
    if (r) Object.assign(r, patch);
    this.touch();
  },
  removeRecurring(id) {
    const i = this.recurrings.findIndex((x) => x.id === id);
    if (i !== -1) this.recurrings.splice(i, 1);
  },
  toggleRecurringActive(id) {
    const r = this.recurrings.find((x) => x.id === id);
    if (r) r.active = !r.active;
    this.touch();
  },
  /** Emite a próxima fatura da assinatura e avança o ciclo. */
  generateInvoiceFromRecurring(id) {
    const recurring = this.recurrings.find((r) => r.id === id);
    if (!recurring) return null;
    const client = this.clientById(recurring.clientId);
    const issuedAt = new Date().toISOString();
    const invoice = {
      id: nextId(this.invoices),
      number: nextInvoiceNumber(this.company),
      clientId: recurring.clientId,
      issuedAt,
      dueAt: addDays(issuedAt, client ? client.paymentTermDays : this.company.defaultTermDays),
      items: recurring.items.map((it) => ({ ...it })),
      discount: 0,
      discountKind: 'valor',
      status: 'enviada',
      payments: [],
      notes: '',
      terms: `Assinatura ${recurring.cycle}.`,
      recurringId: recurring.id,
    };
    this.invoices.unshift(invoice);
    this.company = { ...this.company, nextNumber: this.company.nextNumber + 1 };
    recurring.nextIssueAt = advanceCycle(recurring.nextIssueAt, recurring.cycle);
    recurring.generatedInvoiceIds.push(invoice.id);
    return invoice;
  },

  // ── Despesas ─────────────────────────────────────────────────────────────
  addExpense(data) {
    const expense = { ...data, id: nextId(this.expenses) };
    this.expenses.unshift(expense);
    return expense;
  },
  updateExpense(id, patch) {
    const e = this.expenses.find((x) => x.id === id);
    if (e) Object.assign(e, patch);
    this.touch();
  },
  removeExpense(id) {
    const i = this.expenses.findIndex((x) => x.id === id);
    if (i !== -1) this.expenses.splice(i, 1);
  },
  toggleDeductible(id) {
    const e = this.expenses.find((x) => x.id === id);
    if (e) e.deductible = !e.deductible;
    this.touch();
  },

  reset() {
    const fresh = seedData();
    this.company = fresh.company;
    this.clients = fresh.clients;
    this.invoices = fresh.invoices;
    this.quotes = fresh.quotes;
    this.recurrings = fresh.recurrings;
    this.expenses = fresh.expenses;
    this.touch();
  },
});

/* ─── Editor store — key: iv-editor ───────────────────────────────────────────
   Espelha stores/editor.ts: um único rascunho compartilhado por fatura e
   orçamento (os dois documentos têm a mesma estrutura de itens). */
function isoDate(value) {
  const d = typeof value === 'string' ? new Date(value) : value;
  return d.toISOString().slice(0, 10);
}
function isoDateIn(days) {
  const d = new Date();
  d.setDate(d.getDate() + days);
  return isoDate(d);
}

const savedEditor = load('iv-editor', {});
Alpine.store('editor', {
  draft: savedEditor.draft ?? null,
  open: false,

  init() {
    Alpine.effect(() => {
      this.draft;
      this.revision;
      save('iv-editor', { draft: this.draft });
    });
  },

  revision: 0,
  touch() {
    this.revision++;
  },

  startInvoice(company, client) {
    const term = client ? client.paymentTermDays : company.defaultTermDays;
    this.draft = {
      kind: 'fatura',
      id: null,
      clientId: client ? client.id : 0,
      issuedAt: isoDate(new Date()),
      endAt: isoDateIn(term),
      items: [{ description: '', quantity: 1, unitPrice: 0, taxRate: company.defaultTaxRate }],
      discount: 0,
      discountKind: 'valor',
      notes: '',
      terms: `Pagamento em até ${term} dias corridos.`,
    };
    this.open = true;
  },

  startQuote(company, client) {
    this.draft = {
      kind: 'orcamento',
      id: null,
      clientId: client ? client.id : 0,
      issuedAt: isoDate(new Date()),
      endAt: isoDateIn(15),
      items: [{ description: '', quantity: 1, unitPrice: 0, taxRate: company.defaultTaxRate }],
      discount: 0,
      discountKind: 'valor',
      notes: '',
      terms: '',
    };
    this.open = true;
  },

  editInvoice(invoice) {
    this.draft = {
      kind: 'fatura',
      id: invoice.id,
      clientId: invoice.clientId,
      issuedAt: isoDate(invoice.issuedAt),
      endAt: isoDate(invoice.dueAt),
      items: invoice.items.map((it) => ({ ...it })),
      discount: invoice.discount,
      discountKind: invoice.discountKind,
      notes: invoice.notes,
      terms: invoice.terms,
    };
    this.open = true;
  },

  editQuote(quote) {
    this.draft = {
      kind: 'orcamento',
      id: quote.id,
      clientId: quote.clientId,
      issuedAt: isoDate(quote.issuedAt),
      endAt: isoDate(quote.validUntil),
      items: quote.items.map((it) => ({ ...it })),
      discount: quote.discount,
      discountKind: quote.discountKind,
      notes: quote.notes,
      terms: '',
    };
    this.open = true;
  },

  /** Trocar o cliente reprograma o vencimento pelo prazo padrão dele. */
  setClient(clientId, client) {
    if (!this.draft) return;
    this.draft.clientId = clientId;
    if (this.draft.kind === 'fatura' && client) {
      this.draft.endAt = isoDateIn(client.paymentTermDays);
    }
    this.touch();
  },
  setField(key, value) {
    if (!this.draft) return;
    this.draft[key] = value;
    this.touch();
  },
  addItem(defaultTaxRate) {
    if (!this.draft) return;
    this.draft.items.push({ description: '', quantity: 1, unitPrice: 0, taxRate: defaultTaxRate });
    this.touch();
  },
  updateItem(index, patch) {
    if (!this.draft || !this.draft.items[index]) return;
    Object.assign(this.draft.items[index], patch);
    this.touch();
  },
  removeItem(index) {
    if (!this.draft) return;
    this.draft.items.splice(index, 1);
    this.touch();
  },

  close() {
    this.open = false;
  },
  discard() {
    this.open = false;
    this.draft = null;
  },

  /**
   * Grava o rascunho como fatura ou orçamento (novo ou existente) e devolve o
   * id salvo — port do `save()` do DocumentEditorModal.tsx. Fica aqui, e não
   * numa função do template, para nunca depender dos magics do Alpine.
   */
  save() {
    const draft = this.draft;
    if (!draft) return null;
    const ui = Alpine.store('ui');
    const iv = Alpine.store('iv');

    if (!draft.clientId) {
      ui.notifyError(i18n.t('editor.pickClient'));
      return null;
    }
    if (draft.items.length === 0 || draft.items.every((i) => !i.description.trim())) {
      ui.notifyError(i18n.t('editor.needItems'));
      return null;
    }

    // `YYYY-MM-DD` do input date → ISO ao meio-dia (evita virar o dia por fuso).
    const toIso = (date) => new Date(`${date}T12:00:00`).toISOString();
    const items = draft.items.map((it) => ({ ...it }));
    let savedId = null;

    if (draft.kind === 'fatura') {
      const payload = {
        clientId: draft.clientId,
        issuedAt: toIso(draft.issuedAt),
        dueAt: toIso(draft.endAt),
        items,
        discount: draft.discount,
        discountKind: draft.discountKind,
        notes: draft.notes,
        terms: draft.terms,
      };
      if (draft.id) {
        iv.updateInvoice(draft.id, payload);
        ui.notifySuccess(i18n.t('editor.savedInvoice'));
        savedId = draft.id;
      } else {
        const created = iv.addInvoice({ ...payload, recurringId: null, status: 'rascunho' });
        ui.notifySuccess(i18n.t('editor.createdInvoice', { number: created.number }));
        savedId = created.id;
      }
    } else {
      const payload = {
        clientId: draft.clientId,
        issuedAt: toIso(draft.issuedAt),
        validUntil: toIso(draft.endAt),
        items,
        discount: draft.discount,
        discountKind: draft.discountKind,
        notes: draft.notes,
      };
      if (draft.id) {
        iv.updateQuote(draft.id, payload);
        ui.notifySuccess(i18n.t('editor.savedQuote'));
        savedId = draft.id;
      } else {
        const created = iv.addQuote({ ...payload, status: 'rascunho' });
        ui.notifySuccess(i18n.t('editor.createdQuote', { number: created.number }));
        savedId = created.id;
      }
    }

    this.discard();
    return savedId;
  },

  // Totais ao vivo do rascunho (a tela nunca faz conta própria).
  get subtotal() {
    return this.draft ? invoiceSubtotal(this.draft) : 0;
  },
  get tax() {
    return this.draft ? invoiceTax(this.draft) : 0;
  },
  get discountValue() {
    return this.draft ? invoiceDiscountValue(this.draft) : 0;
  },
  get total() {
    return this.draft ? invoiceTotal(this.draft) : 0;
  },
});

/* ─── Helpers compartilhados com os componentes x-data ────────────────────── */
const INVOICE_STATUSES = ['rascunho', 'enviada', 'paga', 'vencida', 'cancelada'];
const QUOTE_STATUSES = ['rascunho', 'enviado', 'aceito', 'recusado', 'expirado'];
const PAYMENT_METHODS = ['pix', 'transferencia', 'cartao', 'boleto'];
const EXPENSE_CATEGORIES = [
  'software',
  'escritorio',
  'impostos',
  'servicos',
  'marketing',
  'transporte',
  'equipamento',
  'pessoal',
];

window.ivHelpers = {
  INVOICE_STATUSES,
  QUOTE_STATUSES,
  PAYMENT_METHODS,
  EXPENSE_CATEGORIES,
  CYCLES,
  round2,
  lineTotal,
  lineBase,
  lineTax,
  invoiceSubtotal,
  invoiceTax,
  invoiceGross,
  invoiceDiscountValue,
  invoiceTotal,
  invoicePaid,
  invoiceBalance,
  invoicePaidPercent,
  isPartiallyPaid,
  isOverdue,
  effectiveStatus,
  daysOverdue,
  daysUntilDue,
  upcomingDue,
  receivable,
  overdueTotal,
  monthKey,
  receivedInMonth,
  expensesInMonth,
  projectedBalance,
  revenueByMonth,
  revenueByClient,
  revenueByService,
  expensesByCategory,
  simplifiedIncomeStatement,
  estimatedTaxes,
  nextInvoiceNumber,
  nextQuoteNumber,
  addDays,
  advanceCycle,
  recurringAnnualValue,
  monthlyRecurringRevenue,
  filterInvoices,
  clientStatement,
  invoiceStatusCounts,
  paginate,
  pageCount,
  formatCurrency: (v) => formatCurrency(v, i18n.lang),
  formatCompact: (v) => formatCompact(v, i18n.lang),
  formatNumber: (v) => formatNumber(v, i18n.lang),
  formatDate: (iso) => formatDate(iso, i18n.lang),
  formatDateTime: (iso) => formatDateTime(iso, i18n.lang),
  formatTime: (iso) => formatTime(iso, i18n.lang),
};

// Aplica as traduções estáticas do DOM assim que o Alpine sobe ([data-i18n]).
document.addEventListener('alpine:initialized', () => i18n.applyDom(document));

Alpine.start();
