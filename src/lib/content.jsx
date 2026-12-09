import { createContext, useContext, useEffect, useState } from 'react'
import { db } from './backend'
import { DEFAULT_DATA } from '../data/defaults'

const ContentCtx = createContext({ data: DEFAULT_DATA, ready: false })

const TABLES = ['services', 'board', 'clients', 'posts', 'gallery', 'videos', 'jobs', 'library']

// بيحمّل كل المحتوى من الباك اند (PHP + MySQL) مرة واحدة. أي جدول فاضي أو فيه مشكلة → المحتوى الافتراضي.
async function loadAll() {
  const [blocksRes, ...tableRes] = await Promise.all([
    db.from('blocks').select('key,data'),
    ...TABLES.map((t) => db.from(t).select('*').eq('active', true).order('sort_order', { ascending: true })),
  ])
  const data = { ...DEFAULT_DATA, blocks: { ...DEFAULT_DATA.blocks } }
  if (!blocksRes.error) {
    for (const row of blocksRes.data || []) {
      // القيم الفاضية في لوحة التحكم ما بتمسحش الافتراضي
      const clean = Object.fromEntries(Object.entries(row.data || {}).filter(([, v]) => v !== '' && v !== null && v !== undefined))
      data.blocks[row.key] = { ...(DEFAULT_DATA.blocks[row.key] || {}), ...clean }
    }
  }
  TABLES.forEach((t, i) => {
    const r = tableRes[i]
    if (!r.error && r.data && r.data.length) data[t] = r.data
  })
  return data
}

export function ContentProvider({ children }) {
  const [state, setState] = useState({ data: DEFAULT_DATA, ready: false })
  useEffect(() => {
    let alive = true
    loadAll()
      .then((data) => alive && setState({ data, ready: true }))
      .catch(() => alive && setState({ data: DEFAULT_DATA, ready: true }))
    return () => { alive = false }
  }, [])
  return <ContentCtx.Provider value={state}>{children}</ContentCtx.Provider>
}

export const useContent = () => useContext(ContentCtx).data
export const useBlock = (key) => useContext(ContentCtx).data.blocks[key] || {}
export const useReady = () => useContext(ContentCtx).ready

// رقم الهاتف: أرقام بس (بيحوّل الأرقام العربي ٠١٢ لإنجليزي) ويسمح بـ + في الأول
export const cleanPhone = (v) => String(v || '').replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/(?!^\+)[^\d]/g, '').slice(0, 16)
export const validPhone = (v) => { const d = cleanPhone(v).replace(/\D/g, ''); return d.length >= 8 && d.length <= 15 }
export const phoneInput = { type: 'tel', inputMode: 'tel', dir: 'ltr', maxLength: 16, pattern: '\\+?[0-9]{8,15}', onInput: (e) => { const c = cleanPhone(e.target.value); if (c !== e.target.value) e.target.value = c } }

// ─── إرسال رسائل الفورمات ───
// الطبيعي: الرسالة بتتسجل في لوحة التحكم والـ PHP بيبعت الإيميل.
// احتياطي: لو الباك اند مش موجود (زي نسخة Vercel قبل الرفع على cPanel) الرسالة بتتبعت إيميل مباشرة عن طريق FormSubmit.
const FALLBACK_TO = { online: 'info@riqueza-eg.com', default: 'riquezaconsulting123@gmail.com' }
const FALLBACK_LABELS = { online: 'طلب استشارة أونلاين (Zoom)', library: 'طلب دراسة كاملة من المكتبة', consult: 'طلب استشارة', popup: 'طلب استشارة (البوب أب)',
  contact: 'رسالة من صفحة تواصل معنا', footer: 'رسالة من أسفل الموقع', service: 'طلب من صفحة خدمة', careers: 'طلب توظيف' }

async function sendViaFormSubmit(p) {
  const src = String(p.source || '').split(':')[0]
  const to = FALLBACK_TO[src] || FALLBACK_TO.default
  const title = FALLBACK_LABELS[src] || 'رسالة جديدة من الموقع'
  // أسماء الخانات لازم تكون إنجليزي — FormSubmit بيرجّع 500 مع الأسماء العربي. القيم نفسها عادي تكون عربي.
  const fields = { Type: title, Name: p.name, Phone: p.phone, Email: p.email, Company: p.company, Service: p.subject, Message: p.body, Page: p.link }
  const kind = src === 'online' ? 'Online consultation (Zoom)' : src === 'careers' ? 'Job application' : 'Contact request'
  const body = { _subject: `Riqueza website - ${kind}`, _template: 'table', _captcha: 'false' }
  for (const [k, v] of Object.entries(fields)) if (v) body[k] = v
  if (p.email) body._replyto = p.email
  const res = await fetch(`https://formsubmit.co/ajax/${to}`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) })
  const json = await res.json().catch(() => null)
  if (!res.ok || !json || String(json.success) !== 'true') throw new Error(json?.message || `FormSubmit ${res.status}`)
}

export async function sendMessage(payload) {
  const { error } = await db.from('messages').insert({ ...payload, is_read: false })
  if (!error) return
  if (error.unavailable) return sendViaFormSubmit(payload)
  throw error
}
