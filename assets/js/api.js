// Penghubung frontend <-> backend. Muat: <script src="assets/js/api.js"></script>
const API = (() => {
  let csrf = '';
  const newKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)),
    b => b.toString(16).padStart(2, '0')).join('');

  async function request(path, { method = 'GET', body, key } = {}) {
    const headers = { 'Content-Type': 'application/json' };
    if (csrf) headers['X-CSRF-Token'] = csrf;
    if (method === 'POST') headers['Idempotency-Key'] = key || newKey();
    const res = await fetch('api/' + path, {
      method, headers, credentials: 'same-origin',
      body: body ? JSON.stringify(body) : undefined
    });
    const json = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid' }));
    if (!json.success) throw Object.assign(new Error(json.message), { status: res.status, errors: json.errors });
    if (json.data?.csrf_token) csrf = json.data.csrf_token;
    return json.data;
  }

  return {
    newKey,
    register: body => request('auth.php?action=register', { method: 'POST', body }),
    login: body => request('auth.php?action=login', { method: 'POST', body }),
    me: () => request('auth.php?action=me'),           // panggil saat tiap halaman dimuat
    logout: () => request('auth.php?action=logout', { method: 'POST' }),
    get: path => request(path),
    post: (path, body, key) => request(path, { method: 'POST', body, key }),
    put: (path, body) => request(path, { method: 'PUT', body }),
    del: path => request(path, { method: 'DELETE' })
  };
})();
