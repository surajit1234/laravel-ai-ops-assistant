# Laravel AI Operations & Billing Assistant

An enterprise-grade AI billing operations assistant built with **Laravel 12**, **Prism PHP**, **PostgreSQL (`pgvector`)**, **Ollama**, and **Laravel MCP**.

## Architecture & Key Capabilities

1. **Agentic Tool-Calling (`SupportTriageAgent`)**
   - Uses **Prism PHP** with local LLMs (**Ollama `llama3.2`**) to triage billing questions and invoke typed PHP tools (`CheckInvoiceStatusTool`, `SearchPolicyTool`) against live PostgreSQL records.
2. **Semantic RAG Policy Search (`pgvector`)**
   - Chunks internal billing, refund, and SLA documents, generates `768`-dimension embeddings (`nomic-embed-text`), and performs cosine similarity searches using PostgreSQL `pgvector`.
3. **Structured Inbound Email Extraction (`ProcessEmailInvoiceJob`)**
   - Parses raw unstructured vendor/customer billing emails into validated database records (`invoices` & line items) via Laravel Queues and structured LLM schemas.
4. **Custom Model Context Protocol (MCP) Server (`BillingOpsServer`)**
   - Exposes `InvoiceLookupMcpTool` and `PolicySearchMcpTool` over `stdio` so developer AI clients (**VS Code GitHub Copilot Agent Mode**, **Claude Desktop**, **Cursor**) can query live billing data and policies directly from the IDE.

## Tech Stack
- **Backend:** PHP 8.3+, Laravel 12
- **AI & Orchestration:** Prism PHP (`prism-php/prism`), Laravel MCP (`laravel/mcp`), Ollama (`llama3.2`, `nomic-embed-text`)
- **Database & Vector Store:** PostgreSQL 16+ with `pgvector`
- **Testing:** PHPUnit with `Prism::fake()` and `BillingOpsServer::tool()`

## Local Setup

```bash
git clone https://github.com/surajit1234/laravel-ai-ops-assistant.git
cd laravel-ai-ops-assistant
composer install
cp .env.example .env
php artisan key:generate
```

1. Ensure **PostgreSQL** has the `pgvector` extension enabled (`CREATE EXTENSION IF NOT EXISTS vector;`) and configure `DB_*` in `.env`.
2. Pull the required **Ollama** models locally:
   ```bash
   ollama pull llama3.2
   ollama pull nomic-embed-text
   ```
3. Run migrations and seeders:
   ```bash
   php artisan migrate --seed
   ```
4. Run the automated test suite (zero external LLM calls required):
   ```bash
   php artisan test
   ```

## Connecting to VS Code Copilot (MCP)
Add `.vscode/mcp.json`:
```json
{
  "servers": {
    "billing-ops": {
      "type": "stdio",
      "command": "php",
      "args": ["\${workspaceFolder}/artisan", "mcp:start", "billing-ops"]
    }
  }
}
```
Open `.vscode/mcp.json`, click **Start**, switch Copilot Chat to **Agent** mode, and ask:
> *"Check invoice INV-2026-99 and verify whether it qualifies for a refund under our company policies."*
