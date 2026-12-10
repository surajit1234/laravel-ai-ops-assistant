<?php

namespace App\Http\Controllers;

set_time_limit(300);


use App\AI\Agents\SupportTriageAgent;
use App\AI\Services\EmbeddingService;
use App\Jobs\ProcessEmailInvoiceJob;
use App\Models\DocumentChunk;
use App\Models\Invoice;
use Illuminate\Http\Request;

class OpsDashboardController extends Controller
{
    public function index()
    {
        return view('dashboard', [
            'invoices' => Invoice::latest()->take(10)->get(),
            'policies' => DocumentChunk::select('title')->distinct()->get(),
        ]);
    }

    // 1. Simulate or ingest a raw customer email -> queues Redis job -> updates Invoices table
    public function ingestEmail(Request $request)
    {        
        $data = $request->validate([
            'subject' => 'required|string|max:255',
            'body'    => 'required|string|max:5000',
        ]);

        // Use dispatchSync() if queue worker isn't running, or dispatch() for Redis async
        ProcessEmailInvoiceJob::dispatchSync($data['subject'], $data['body']);

        return back()->with('status', 'Email processed via AI Extractor & synced to PostgreSQL.');
    }

    // 2. Upload company policy -> generates 768-dim pgvector embeddings
    public function ingestPolicy(Request $request, EmbeddingService $rag)
    {
        $data = $request->validate([
            'title'   => 'required|string|max:150',
            'content' => 'required|string|max:10000',
        ]);

        $count = $rag->ingestDocument($data['title'], $data['content']);

        return back()->with('status', "Policy indexed into pgvector ({$count} chunks).");
    }

    // 3. Ask the AI Agent (combines live SQL Tool Calling + pgvector RAG)
    public function askAssistant(Request $request, SupportTriageAgent $agent, EmbeddingService $rag)
    {
        $data = $request->validate([
            'mode'     => 'required|in:agent,policy',
            'question' => 'required|string|max:1000',
        ]);

        $answer = $agent->handle($data['question']);

        return back()->with([
            'question' => $data['question'],
            'answer'   => $answer,
            'mode'     => $data['mode'],
        ]);
    }
}
