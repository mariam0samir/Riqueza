-- شغّلي الملف ده مرة واحدة في Supabase ← SQL Editor

-- مكتبة ركويزا: نبذات (الدراسة الكاملة بالطلب)
alter table public.library add column if not exists access text not null default 'free';
alter table public.library add column if not exists highlights_ar text;
alter table public.library add column if not exists highlights_en text;
alter table public.library alter column file_url drop not null;
