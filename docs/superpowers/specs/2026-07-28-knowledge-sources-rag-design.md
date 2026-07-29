# Knowledge Sources + RAG Design

**Date:** 2026-07-28  
**Status:** Approved — implementing  
**Goal:** Full knowledge pipeline for WhatsApp AI auto-reply: uploads + URL pages + site crawl + scheduled refresh + embedding RAG.

## Architecture

1. `bot_knowledge_sources` — upload | url | site  
2. `bot_knowledge_pages` — extracted page/document text per source  
3. `bot_knowledge_chunks` — ~600-char chunks with JSON embedding vectors  

Sync job: fetch/crawl → clean HTML → chunk → embed via Laravel AI (`text-embedding-3-small`) → store.  

Reply path: embed question → cosine top-K chunks → inject into auto-reply system prompt (keep domains/topics/marketing facts).  

Admin: CRUD sources, sync now, status, optional domain link, refresh interval.  

Storage: MySQL JSON embeddings + PHP cosine (no external vector DB in v1).
