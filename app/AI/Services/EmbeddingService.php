<?php
namespace App\AI\Services;

use App\Models\DocumentChunk;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Facades\Prism;
use Pgvector\Laravel\Distance;

class EmbeddingService
{
    // Implementation for embedding service
    public function ingestDocument(string $title, string $fullText, int $chunkSize = 500): int
    {
        $chunks = $this->splitTextIntoChunks($fullText, $chunkSize);

        foreach ($chunks as $chunk) {
            DocumentChunk::create([
                'title' => $title,
                'content' => $chunk,
                'embedding' => $this->generateEmbedding($chunk),
            ]);
        }

        return count($chunks);
    }

    public function answerQuestion(string $question): string
    {
        if (DocumentChunk::count() === 0) {
            return 'No company policy documents have been indexed yet. Please add a policy first.';
        }

        $queryVector = $this->generateEmbedding($question);
        //dd($queryVector);

        $matches = DocumentChunk::query()
            ->nearestNeighbors( 'embedding', $queryVector, Distance::Cosine)            
            ->take(3)
            ->get();

        $context = $matches->pluck('content')->implode("\n------\n");    

        return Prism::text()
            ->using(Provider::Ollama, 'llama3.2')
            ->withClientOptions(['timeout' => 120])
            ->withSystemPrompt("Answer strictly using the provided company policy context. If the answer is not in the context, say \'I do not have enough information.'\n\nContext:\n{$context}")
            ->withprompt($question)
            ->asText()
            ->text;
    }


    private function generateEmbedding(string $text): array
    {
        return Prism::embeddings()
            ->using(Provider::Ollama, 'nomic-embed-text')
            ->withClientOptions(['timeout' => 120])
            ->fromInput($text)
            ->asEmbeddings()
            ->embeddings[0]
            ->embedding
            ;
    }

    private function splitTextIntoChunks(string $text, int $chunkSize): array
    {
        return str_split(trim($text), $chunkSize);
    }
}
