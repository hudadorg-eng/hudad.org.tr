import { getCollection, type CollectionEntry } from 'astro:content';
import type { Lang } from '../data/site';

const byDateDesc = <T extends { data: { date: string } }>(a: T, b: T) => b.data.date.localeCompare(a.data.date);

/** "tr/slug" → { lang: 'tr', slug: 'slug' } */
export const splitId = (id: string) => {
  const [lang, ...rest] = id.split('/');
  return { lang: lang as Lang, slug: rest.join('/') };
};

/** Dile göre duyurular; o dilde hiç yoksa Türkçeye düşer. */
export async function getDuyurular(lang: Lang = 'tr') {
  const all = await getCollection('duyurular', (e) => !!e.data.title);
  const inLang = all.filter((e) => splitId(e.id).lang === lang);
  const list = inLang.length ? inLang : all.filter((e) => splitId(e.id).lang === 'tr');
  return list.sort(byDateDesc);
}

/** Bugünden itibaren yaklaşan etkinlikler (yoksa son eklenenler). */
export async function getUpcomingEvents(limit = 4) {
  const all = (await getCollection('etkinlikler')).sort((a, b) => a.data.date.localeCompare(b.data.date));
  const today = new Date().toISOString().slice(0, 10);
  const upcoming = all.filter((e) => e.data.date >= today);
  return (upcoming.length ? upcoming : all.slice(-limit)).slice(0, limit);
}

export async function getSayfa(path: string, lang: Lang = 'tr'): Promise<CollectionEntry<'sayfalar'> | undefined> {
  const all = await getCollection('sayfalar', (e) => !!e.data.title);
  return all.find((e) => e.data.path === path && splitId(e.id).lang === lang);
}
