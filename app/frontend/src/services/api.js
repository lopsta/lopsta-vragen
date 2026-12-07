export async function api(path, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const headers = { Accept: 'application/json', ...(options.headers || {}) };
  if (options.body && !(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
  if (['POST', 'PUT', 'PATCH', 'DELETE'].includes(method) && path.startsWith('/api/admin/') && path !== '/api/admin/login') {
    headers['X-CSRF-Token'] = window.__SURVEY_CSRF__ || '';
  }
  const response = await fetch(path, { credentials: 'same-origin', ...options, method, headers, body: options.body && !(options.body instanceof FormData) ? JSON.stringify(options.body) : options.body });
  const type = response.headers.get('content-type') || '';
  const payload = type.includes('application/json') ? await response.json() : null;
  if (!response.ok) {
    const error = new Error(payload?.error?.message || `HTTP ${response.status}`);
    error.code = payload?.error?.code || 'HTTP_ERROR';
    error.status = response.status;
    error.details = payload?.error?.details || null;
    throw error;
  }
  return payload;
}
