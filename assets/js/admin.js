import { icons } from './ui.js';
import { initServices } from './admin/services.js';
import { initCustomers } from './admin/customers.js';
import { initTransactions, initTransactionCreate, initTransactionShow } from './admin/transactions.js';

// Entry halaman admin: pilih modul sesuai atribut data-page di view.
const page = document.querySelector('[data-page]')?.dataset.page;
({ services: initServices, customers: initCustomers, transactions: initTransactions, 'transaction-create': initTransactionCreate, 'transaction-show': initTransactionShow })[page]?.();
icons();
