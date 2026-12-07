const icon = body => ({ width: 24, height: 24, body });
export const icons = {
  dashboard: icon('<path fill="currentColor" d="M3 3h8v8H3zm10 0h8v5h-8zM3 13h8v8H3zm10-3h8v11h-8z"/>'),
  survey: icon('<path fill="currentColor" d="M5 3h14a2 2 0 0 1 2 2v16H3V5a2 2 0 0 1 2-2m2 4v2h10V7zm0 4v2h10v-2zm0 4v2h7v-2z"/>'),
  people: icon('<path fill="currentColor" d="M16 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M8 12a3 3 0 1 0 0-6 3 3 0 0 0 0 6m8 1c-3.3 0-6 1.8-6 4v3h12v-3c0-2.2-2.7-4-6-4M8 14c-2.8 0-5 1.5-5 3.4V20h5v-3c0-1 .4-2 1.1-2.8A8 8 0 0 0 8 14"/>'),
  chart: icon('<path fill="currentColor" d="M4 20V10h4v10zm6 0V4h4v16zm6 0v-7h4v7z"/>'),
  report: icon('<path fill="currentColor" d="M6 2h9l5 5v15H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2m8 2v5h5M8 13h8v2H8zm0 4h8v2H8z"/>'),
  add: icon('<path fill="currentColor" d="M11 5h2v6h6v2h-6v6h-2v-6H5v-2h6z"/>'),
  save: icon('<path fill="currentColor" d="M4 3h13l3 3v15H4zm3 2v5h9V5zm0 9v5h10v-5z"/>'),
  check: icon('<path fill="currentColor" d="m9 17-5-5 1.4-1.4L9 14.2 18.6 4.6 20 6z"/>'),
  copy: icon('<path fill="currentColor" d="M8 7h12v14H8zM4 3h12v2H6v12H4z"/>'),
  logout: icon('<path fill="currentColor" d="M10 3h10v18H10v-2h8V5h-8zm1 5 5 4-5 4v-3H3v-2h8z"/>'),
  next: icon('<path fill="currentColor" d="m9 5 7 7-7 7-1.4-1.4 5.6-5.6-5.6-5.6z"/>'),
  back: icon('<path fill="currentColor" d="m15 5-7 7 7 7 1.4-1.4-5.6-5.6 5.6-5.6z"/>'),
  up: icon('<path fill="currentColor" d="m5 15 7-7 7 7-1.4 1.4-5.6-5.6-5.6 5.6z"/>'),
  down: icon('<path fill="currentColor" d="m5 9 7 7 7-7-1.4-1.4-5.6 5.6-5.6-5.6z"/>'),
  lock: icon('<path fill="currentColor" d="M6 10V8a6 6 0 1 1 12 0v2h2v12H4V10zm2 0h8V8a4 4 0 1 0-8 0z"/>')
};
