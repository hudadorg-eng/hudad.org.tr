import { defineConfig } from 'astro/config';

export default defineConfig({
  site: 'https://hudad.org.tr',
  trailingSlash: 'ignore',
  build: { format: 'directory' },
});
