// İçerik koleksiyonları — yönetim paneli (Decap CMS) bu klasörlere yazar.
// Alanlar public/admin/config.yml ile birebir uyumlu olmalıdır.
import { defineCollection, z } from 'astro:content';
import { glob } from 'astro/loaders';

const isoDate = z.coerce.date().transform((d) => d.toISOString().slice(0, 10));
const optDate = z.union([isoDate, z.literal(''), z.null()]).optional().transform((v) => v || undefined);
const optStr = z.string().nullish().transform((v) => v || undefined);

const duyurular = defineCollection({
  loader: glob({ pattern: '**/*.md', base: './src/content/duyurular' }),
  // Çevirisi girilmemiş (başlıksız) dil dosyaları geçerli sayılır ama sitede gösterilmez
  schema: z.object({
    title: z.string().default(''),
    date: isoDate,
    tag: z.string().default('Duyuru'),
    excerpt: z.string().nullish().transform((v) => v ?? ''),
    featured: z.boolean().default(false),
    image: optStr,
  }),
});

const etkinlikler = defineCollection({
  loader: glob({ pattern: '**/*.md', base: './src/content/etkinlikler' }),
  schema: z.object({
    title: z.string(),
    date: isoDate,
    place: z.string().default(''),
    type: z.enum(['bilgilendirme', 'egitim', 'calistay', 'takvim', 'diger']).default('diger'),
    link: optStr,
    kayit: z.boolean().default(false),
  }),
});

const belgeler = defineCollection({
  loader: glob({ pattern: '**/*.md', base: './src/content/belgeler' }),
  schema: z.object({
    title: z.string(),
    category: z.enum(['olcutler', 'rehber', 'yonergeler', 'kilavuzlar', 'formlar']),
    version: z.coerce.string().nullish().transform((v) => v || ''),
    organ: optStr,
    approved: optDate,
    effective: optDate,
    summary: optStr,
    draft: z.boolean().default(false),
    file: optStr,
    file2: optStr,
    current: z.boolean().default(true),
    repealed: optDate,
    changes: optStr,
  }),
});

const programlar = defineCollection({
  loader: glob({ pattern: '**/*.md', base: './src/content/programlar' }),
  schema: z.object({
    university: z.string(),
    faculty: z.string().default('Hukuk Fakültesi'),
    language: z.string().default('Türkçe'),
    decision_type: z.enum(['SGD', 'AR', 'AZ', 'RU', 'ZU', 'S']),
    decision: isoDate,
    valid_until: z.string(),
    summary: optStr,
    report: optStr,
  }),
});

const sayfalar = defineCollection({
  loader: glob({ pattern: '**/*.md', base: './src/content/sayfalar' }),
  schema: z.object({
    title: z.string().default(''),
    path: z.string(),
    lead: optStr,
  }),
});

export const collections = { duyurular, etkinlikler, belgeler, programlar, sayfalar };
