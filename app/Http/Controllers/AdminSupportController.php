<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportMessage;
use App\Models\SupportKnowledgeArticle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminSupportController extends Controller
{
    public function summary()
    {
        return response()->json([
            'total' => SupportTicket::count(),
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'waiting' => SupportTicket::where('status', 'waiting')->count(),
            'resolved' => SupportTicket::where('status', 'resolved')->count(),
            'closed' => SupportTicket::where('status', 'closed')->count(),
        ]);
    }

    public function index(Request $request)
    {
        $query = SupportTicket::query()
            ->withCount('messages')
            ->latest();

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($q) use ($search) {
                $q->where('protocol', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('requester_name', 'like', "%{$search}%")
                    ->orWhere('requester_email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        return response()->json(
            $query->paginate(15)
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'requester_name' => ['required', 'string', 'max:255'],
            'requester_email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
        ]);

        $ticket = DB::transaction(function () use ($data) {
            $ticket = SupportTicket::create([
                ...$data,
                'protocol' => 'SUP-' . strtoupper(Str::random(10)),
                'status' => 'open',
                'source' => 'manual',
            ]);

            $ticket->messages()->create([
                'sender_type' => 'admin',
                'sender_name' => 'Super Admin',
                'message' => $data['description'],
                'is_internal' => false,
            ]);

            return $ticket;
        });

        return response()->json(
            $ticket->load('messages'),
            201
        );
    }

    public function show(SupportTicket $ticket)
    {
        return response()->json(
            $ticket->load(['messages' => fn ($q) => $q->oldest()])
        );
    }

    public function update(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:open,in_progress,waiting,resolved,closed'],
            'priority' => ['sometimes', 'in:low,normal,high,urgent'],
        ]);

        if (($data['status'] ?? null) === 'resolved') {
            $data['resolved_at'] = now();
        } elseif (isset($data['status']) && $data['status'] !== 'resolved') {
            $data['resolved_at'] = null;
        }

        $ticket->update($data);

        return response()->json($ticket->fresh()->load('messages'));
    }

    public function destroy(SupportTicket $ticket)
    {
        $ticket->delete();

        return response()->json([
            'message' => 'Chamado excluído com sucesso.',
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        $message = $ticket->messages()->create([
            'user_id' => $user->id,
            'sender_type' => 'admin',
            'sender_name' => $user->name,
            'message' => $data['message'],
            'is_internal' => $data['is_internal'] ?? false,
        ]);

        if (!($data['is_internal'] ?? false) && $ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        }

        return response()->json($message, 201);
    }

    public function knowledgeIndex()
    {
        return response()->json(
            SupportKnowledgeArticle::latest()->paginate(15)
        );
    }

    public function knowledgeStore(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
            'category' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json(
            SupportKnowledgeArticle::create($data),
            201
        );
    }

    public function knowledgeUpdate(Request $request, SupportKnowledgeArticle $article)
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'content' => ['sometimes', 'string', 'max:20000'],
            'category' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $article->update($data);

        return response()->json($article->fresh());
    }

    public function knowledgeDestroy(SupportKnowledgeArticle $article)
    {
        $article->delete();

        return response()->json([
            'message' => 'Artigo excluído com sucesso.',
        ]);
    }

    public function settings()
    {
        return response()->json(
            DB::table('support_settings')->where('id', 1)->first()
        );
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'ai_enabled' => ['sometimes', 'boolean'],
            'email_enabled' => ['sometimes', 'boolean'],
        ]);

        // Ativação bloqueada até que as integrações sejam instaladas.
        DB::table('support_settings')->where('id', 1)->update([
            'ai_enabled' => false,
            'email_enabled' => false,
            'updated_at' => now(),
        ]);

        return response()->json([
            'ai_enabled' => false,
            'email_enabled' => false,
            'message' => 'Integrações reservadas para configuração futura.',
        ]);
    }
}
