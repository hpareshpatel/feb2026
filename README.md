# React + Vite Supabase PPTX Generator

Simple app that pulls rows from a Supabase table and turns them into a downloadable `.pptx` file.

## Run locally

```bash
npm install
cp .env.example .env
# fill in Supabase values in .env
npm run dev
```

## How it works

- Uses `@supabase/supabase-js` to query a table.
- Uses `pptxgenjs` to create slides.
- Uses `file-saver` to download the generated `.pptx`.
