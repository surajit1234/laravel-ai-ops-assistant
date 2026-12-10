<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laravel AI Ops Assistant — Invoice, RAG & Agentic MCP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen font-sans antialiased">

    <!-- Top Navbar -->
    <header class="border-b border-slate-800 bg-slate-900/80 backdrop-blur sticky top-0 z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight flex items-center gap-2">
                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                    Laravel AI Ops Assistant
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">
                    Laravel 13 • Prism Orchestration • PostgreSQL + pgvector RAG • Agentic Tool Calling • Laravel MCP
                </p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-md bg-slate-800 border border-slate-700 text-slate-300">
                    LLM: Ollama (llama3.2)
                </span>
                <span class="px-2.5 py-1 rounded-md bg-slate-800 border border-slate-700 text-slate-300">
                    Embed: nomic-embed-text (768d)
                </span>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

        <!-- Flash Status / Validation Alerts -->
        @if (session('status'))
            <div class="p-4 rounded-lg bg-emerald-950/70 border border-emerald-700 text-emerald-200 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-lg bg-rose-950/70 border border-rose-700 text-rose-200 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 3-Column AI Operations Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- PANEL 1: Structured Email Extraction -->
            <section class="bg-slate-900 border border-slate-800 rounded-xl p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold uppercase tracking-wider text-indigo-400">Pillar 1 • Structured JSON</span>
                        <button type="button" onclick="fillSampleEmail()"
                            class="text-xs text-indigo-300 hover:text-indigo-200 underline">
                            Fill Sample Email
                        </button>
                    </div>
                    <h2 class="text-lg font-semibold text-white mb-1">Inbound Email Extractor</h2>
                    <p class="text-xs text-slate-400 mb-4">
                        Extracts validated JSON fields via Prism Schema and upserts into PostgreSQL.
                    </p>

                    <form action="{{ route('emails.ingest') }}" method="POST" class="space-y-3" onsubmit="setLoading(this)">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Email Subject</label>
                            <input id="email_subject" type="text" name="subject" required
                                placeholder="e.g. Payment Confirmation - INV-2026-99"
                                class="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Email Body</label>
                            <textarea id="email_body" name="body" rows="5" required
                                placeholder="Paste raw customer billing email..."
                                class="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white focus:border-indigo-500 focus:outline-none"></textarea>
                        </div>
                        <button type="submit"
                            class="w-full py-2.5 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium transition">
                            Extract & Save Invoice
                        </button>
                    </form>
                </div>
                <p class="text-[11px] text-slate-500 mt-4">
                    CLI IMAP Sync: <code class="text-slate-300">php artisan app:fetch-invoice-emails</code>
                </p>
            </section>

            <!-- PANEL 2: RAG Policy Ingestion (pgvector) -->
            <section class="bg-slate-900 border border-slate-800 rounded-xl p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Pillar 2 • RAG & pgvector</span>
                        <button type="button" onclick="fillSamplePolicy()"
                            class="text-xs text-emerald-300 hover:text-emerald-200 underline">
                            Fill Sample Policy
                        </button>
                    </div>
                    <h2 class="text-lg font-semibold text-white mb-1">Company Policy Indexer</h2>
                    <p class="text-xs text-slate-400 mb-4">
                        Chunks SOP text, generates 768-dim vectors, and stores in HNSW-indexed PostgreSQL.
                    </p>

                    <form action="{{ route('policies.ingest') }}" method="POST" class="space-y-3" onsubmit="setLoading(this)">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Policy Title</label>
                            <input id="policy_title" type="text" name="title" required
                                placeholder="e.g. Enterprise Refund Policy"
                                class="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Policy Document Text</label>
                            <textarea id="policy_content" name="content" rows="5" required
                                placeholder="Paste billing rules, refund windows, or SLA terms..."
                                class="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none"></textarea>
                        </div>
                        <button type="submit"
                            class="w-full py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-medium transition">
                            Embed & Index into pgvector
                        </button>
                    </form>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-800">
                    <span class="text-[11px] text-slate-400 block mb-1.5">Indexed Knowledge Base Documents:</span>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($policies as $policy)
                            <span class="px-2 py-0.5 rounded bg-emerald-950 border border-emerald-800 text-emerald-300 text-xs">
                                {{ $policy->title }}
                            </span>
                        @empty
                            <span class="text-xs text-slate-500 italic">No policies indexed yet.</span>
                        @endforelse
                    </div>
                </div>
            </section>

            <!-- PANEL 3: Agentic Tool Calling & Policy Q&A -->
            <section class="bg-slate-900 border border-slate-800 rounded-xl p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold uppercase tracking-wider text-amber-400">Pillar 3 • Agentic AI & RAG</span>
                        <button type="button" onclick="fillSampleQuestion()"
                            class="text-xs text-amber-300 hover:text-amber-200 underline">
                            Fill Sample Prompt
                        </button>
                    </div>
                    <h2 class="text-lg font-semibold text-white mb-1">AI Operations Assistant</h2>
                    <p class="text-xs text-slate-400 mb-4">
                        Query live PostgreSQL invoices via autonomous Tool Calling or search policy vectors.
                    </p>

                    <form action="{{ route('assistant.ask') }}" method="POST" class="space-y-3" onsubmit="setLoading(this)">
                        @csrf                        
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Your Question</label>
                            <textarea id="assistant_question" name="question" rows="3" required
                                placeholder="Ask about an invoice status or company refund policy..."
                                class="w-full rounded-lg bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none">{{ session('question') }}</textarea>
                        </div>
                        <button type="submit"
                            class="w-full py-2.5 px-4 rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-sm font-medium transition">
                            Ask Assistant
                        </button>
                    </form>

                    @if (session('answer'))
                        <div class="mt-4 p-3.5 rounded-lg bg-slate-950 border border-amber-700/60">
                            <span class="text-[11px] font-semibold uppercase text-amber-400 block mb-1">
                                AI Response ({{ session('mode') === 'agent' ? 'Tool Agent' : 'RAG' }})
                            </span>
                            <p class="text-sm text-slate-200 whitespace-pre-line leading-relaxed">{{ session('answer') }}</p>
                        </div>
                    @endif
                </div>

                <p class="text-[11px] text-slate-500 mt-4">
                    Pillar 4 MCP Server: <code class="text-slate-300">php artisan mcp:start billing-ops</code>
                </p>
            </section>
        </div>

        <!-- LIVE POSTGRESQL INVOICES LIST -->
        <section class="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold text-white">Live PostgreSQL Invoices</h3>
                    <p class="text-xs text-slate-400">Populated automatically via Email Extractor or IMAP Inbox Sync</p>
                </div>
                <span class="text-xs text-slate-400">Showing latest {{ $invoices->count() }} records</span>
            </div>

            <div class="divide-y divide-slate-800">
                <div class="grid grid-cols-5 px-6 py-3 bg-slate-950/60 text-xs uppercase text-slate-400 font-semibold">
                    <div>Invoice #</div>
                    <div>Customer Name</div>
                    <div>Amount</div>
                    <div>Status</div>
                    <div class="text-right">Updated</div>
                </div>

                @forelse ($invoices as $invoice)
                    <div class="grid grid-cols-5 px-6 py-3.5 text-sm items-center hover:bg-slate-800/40">
                        <div class="font-mono font-medium text-indigo-300">{{ $invoice->invoice_number }}</div>
                        <div class="text-slate-200">{{ $invoice->customer_name }}</div>
                        <div class="text-slate-200">${{ number_format((float) $invoice->amount, 2) }}</div>
                        <div>
                            @if ($invoice->status === 'paid')
                                <span class="px-2 py-0.5 rounded-full text-xs bg-emerald-950 text-emerald-300 border border-emerald-800">Paid</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs bg-amber-950 text-amber-300 border border-amber-800">{{ ucfirst($invoice->status) }}</span>
                            @endif
                        </div>
                        <div class="text-right text-slate-400 text-xs">{{ $invoice->updated_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="px-6 py-8 text-center text-slate-500 text-sm">
                        No invoices in PostgreSQL yet. Use "Fill Sample Email" above to test extraction!
                    </div>
                @endforelse
            </div>
        </section>
    </main>

    <script>
        function fillSampleEmail() {
            document.getElementById('email_subject').value = 'Payment Confirmation - Invoice INV-2026-99';
            document.getElementById('email_body').value =
                "Hi Billing Team,\n\nThis is to confirm that BlueStar Logistics Pvt Ltd has wired $2,450.00 today toward Invoice INV-2026-99. Please update our account status.\n\nRegards,\nRahul Sharma";
        }

        function fillSamplePolicy() {
            document.getElementById('policy_title').value = 'Enterprise Refund & SLA Policy';
            document.getElementById('policy_content').value =
                "Enterprise invoices over $1,000 are eligible for a full refund within 14 days of payment if approved by a billing manager. Standard invoices under $1,000 have a 7-day refund window. Late payments after 30 days incur a 2% monthly fee.";
        }

        function fillSampleQuestion() {
            document.getElementById('assistant_question').value =
                'Check invoice INV-2026-99 and tell me if BlueStar Logistics is eligible for a refund under our company policy.';
        }


        function setLoading(form) {
            const btn = form.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            btn.innerText = 'Running Local Ollama AI...';
        }
    </script>
</body>
</html>    
