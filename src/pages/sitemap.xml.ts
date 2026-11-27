// Site haritası: yalnızca içeriği olan sayfaları listeler ("hazırlanıyor" sayfaları hariç),
// Türkçe/İngilizce karşılıklarını hreflang ile belirtir.
import type { APIRoute } from 'astro';
import { getCollection } from 'astro:content';
import { nav, utilityNav, legalNav, builtPages } from '../data/site';
import { getDuyurular, splitId } from '../lib/content';

export const GET: APIRoute = async ({ site }) => {
  const base = site!.toString().replace(/\/$/, '');
  const sayfalar = await getCollection('sayfalar', (e) => !!e.data.title);
  const hasContent = (path: string, lang: 'tr' | 'en') => sayfalar.some((e) => e.data.path === path && splitId(e.id).lang === lang);

  type Url = { loc: string; alt?: { tr: string; en: string }; lastmod?: string };
  const urls: Url[] = [];
  // Site dizin biçiminde üretilir (/belgeler/); adresler yönlendirmesiz olsun diye sonda / bulunur
  const slash = (p: string) => (p.endsWith('/') ? p : p + '/');
  const add = (trPath: string, enExists: boolean, lastmod?: string) => {
    const tr = base + slash(trPath);
    const en = base + (trPath === '/' ? '/en/' : '/en' + slash(trPath));
    if (enExists) {
      urls.push({ loc: tr, alt: { tr, en }, lastmod });
      urls.push({ loc: en, alt: { tr, en }, lastmod });
    } else urls.push({ loc: tr, lastmod });
  };

  add('/', true);
  for (const p of builtPages) if (p !== '/') add(p, false);

  const menuPaths = new Set(
    [...nav.flatMap((g) => [g, ...(g.children ?? [])]), ...utilityNav, ...legalNav]
      .map((n) => n.href).filter((h) => !h.includes('#') && !builtPages.has(h)),
  );
  for (const p of menuPaths) if (hasContent(p, 'tr')) add(p, hasContent(p, 'en'));

  for (const d of await getDuyurular('tr')) add(`/duyurular/${splitId(d.id).slug}`, false, d.data.date);

  const xml = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
${urls.map((u) => `  <url>
    <loc>${u.loc}</loc>${u.lastmod ? `\n    <lastmod>${u.lastmod}</lastmod>` : ''}${u.alt ? `
    <xhtml:link rel="alternate" hreflang="tr" href="${u.alt.tr}"/>
    <xhtml:link rel="alternate" hreflang="en" href="${u.alt.en}"/>` : ''}
  </url>`).join('\n')}
</urlset>
`;
  return new Response(xml, { headers: { 'Content-Type': 'application/xml; charset=utf-8' } });
};
