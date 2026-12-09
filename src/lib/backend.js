// ═══════════ الاتصال بالباك اند (PHP + MySQL على استضافة الشركة) ═══════════
// نفس طريقة الاستخدام اللي كانت مع Supabase: db.from('services').select('*').eq('active', true)
// الرابط الافتراضي /api (نفس الدومين). وقت التجربة على جهازك ممكن تحطي VITE_API_URL=https://riqueza-eg.com/api في .env
const BASE = (import.meta.env.VITE_API_URL || '/api').replace(/\/$/, '')
const TOKEN_KEY = 'rq-admin-token'

const getToken = () => { try { return localStorage.getItem(TOKEN_KEY) || '' } catch { return '' } }
const setToken = (t) => { try { t ? localStorage.setItem(TOKEN_KEY, t) : localStorage.removeItem(TOKEN_KEY) } catch { /* ignore */ } }

async function call(route, body, isForm = false) {
  const headers = {}
  const tok = getToken()
  if (tok) headers['X-Auth-Token'] = tok
  if (!isForm) headers['Content-Type'] = 'application/json'
  try {
    const res = await fetch(`${BASE}/?r=${route}`, { method: 'POST', headers, body: isForm ? body : JSON.stringify(body || {}) })
    const json = await res.json().catch(() => null)
    if (!json) return { data: null, error: { message: `الخادم رجّع رد غير متوقع (${res.status})`, unavailable: true } }
    if (res.status === 401 && route !== 'login' && tok) { setToken(''); emit(null) } // انتهت الجلسة
    return { data: json.data ?? null, count: json.count ?? null, error: json.error || null }
  } catch {
    return { data: null, error: { message: 'مش قادر يوصل للخادم — اتأكدي من الإنترنت أو إن فولدر api مرفوع', unavailable: true } }
  }
}

// ─── منشئ الاستعلامات ───
class Query {
  constructor(table) { this.q = { table, op: 'select', filters: [], order: [] } }
  select(columns = '*', opts = {}) { if (this.q.op === 'select') { this.q.columns = columns; if (opts.count) this.q.count = opts.count; if (opts.head) this.q.head = true } return this }
  insert(values) { this.q.op = 'insert'; this.q.values = values; return this }
  update(values) { this.q.op = 'update'; this.q.values = values; return this }
  upsert(values) { this.q.op = 'upsert'; this.q.values = values; return this }
  delete() { this.q.op = 'delete'; return this }
  eq(col, val) { this.q.filters.push([col, 'eq', val]); return this }
  neq(col, val) { this.q.filters.push([col, 'neq', val]); return this }
  order(col, opts = {}) { this.q.order.push([col, opts.ascending !== false]); return this }
  limit(n) { this.q.limit = n; return this }
  maybeSingle() { this.q.single = true; return this }
  single() { this.q.single = true; return this }
  then(resolve, reject) { return call('db', this.q).then(resolve, reject) }
}

// ─── تسجيل الدخول ───
const listeners = new Set()
function emit(session) { listeners.forEach((fn) => fn(session ? 'SIGNED_IN' : 'SIGNED_OUT', session)) }

const auth = {
  async getSession() {
    if (!getToken()) return { data: { session: null }, error: null }
    const r = await call('session')
    const session = r.data?.session || null
    if (!session) setToken('')
    return { data: { session }, error: r.error }
  },
  onAuthStateChange(fn) {
    listeners.add(fn)
    return { data: { subscription: { unsubscribe: () => listeners.delete(fn) } } }
  },
  async signInWithPassword({ email, password }) {
    const r = await call('login', { email, password })
    if (r.error || !r.data?.session) return { data: null, error: r.error || { message: 'فشل الدخول' } }
    setToken(r.data.session.access_token)
    emit(r.data.session)
    return { data: r.data, error: null }
  },
  async signOut() {
    await call('logout')
    setToken('')
    emit(null)
    return { error: null }
  },
}

export const db = {
  from: (table) => new Query(table),
  rpc: (name) => (name === 'is_admin' ? call('is_admin') : Promise.resolve({ data: null, error: { message: 'rpc غير مدعوم' } })),
  auth,
}

// رفع صورة أو ملف → بيرجع الرابط
export async function uploadFile(file) {
  const fd = new FormData()
  fd.append('file', file)
  const r = await call('upload', fd, true)
  if (r.error) throw new Error(r.error.message)
  return r.data.url
}

// مستخدمي لوحة التحكم (الأدمن)
export const admins = {
  list: () => call('admins', { op: 'list' }),
  add: (email, password) => call('admins', { op: 'add', email, password }),
  remove: (id) => call('admins', { op: 'delete', id }),
  changePassword: (current, password) => call('admins', { op: 'password', current, password }),
  mailTest: () => call('mail_test', {}),
}
