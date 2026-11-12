<?php

namespace App\Http\Controllers;

use App\Models\AiFile;
use App\Models\AiMessage;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiException;
use App\Services\Ai\ReportTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Tanya AI: the chat page and its one question endpoint. */
class AiController extends Controller
{
    public function __construct(private AiAssistant $assistant)
    {
    }

    public function index(Request $request)
    {
        $thread = $this->thread($request);
        $messages = AiMessage::where('user_id', $request->user()->id)->where('thread', $thread)->orderBy('id')->limit(60)->get()
            ->map(fn ($m) => $this->payload($m))->values();

        $user = $request->user();
        $ideas = collect([
            ['Rangkum penjualan hari ini', 'reports.sales'],
            ['Menu apa yang paling laku minggu ini?', 'reports.sales'],
            ['Bagaimana laba bersih bulan ini?', 'reports.finance'],
            ['Kasir mana yang perlu saya perhatikan bulan ini?', 'reports.finance'],
            ['Bahan apa yang harus dibeli besok?', 'purchases.manage'],
        ])->filter(fn ($i) => $user->can($i[1]))->pluck(0)->values();

        return view('ai.index', [
            'messages' => $messages, 'ideas' => $ideas, 'enabled' => $this->assistant->enabled(),
            'used' => $this->assistant->usedToday($user), 'limit' => $this->assistant->limit(),
        ]);
    }

    public function ask(Request $request)
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']], ['message.required' => 'Tulis pertanyaannya dulu.']);
        try {
            $answer = $this->assistant->ask($request->user(), $this->thread($request), $data['message']);
        } catch (AiException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
        return response()->json(['message' => $this->payload($answer), 'used' => $this->assistant->usedToday($request->user()), 'limit' => $this->assistant->limit()]);
    }

    /** A report file, only for the person who asked for it and until it expires. */
    public function file(Request $request, string $file)
    {
        $f = AiFile::where('id', $file)->where('user_id', $request->user()->id)->where('expires_at', '>', now())->firstOrFail();
        abort_unless(Storage::disk('local')->exists($f->path), 404, 'Berkas sudah dihapus. Minta laporannya lagi.');
        return Storage::disk('local')->download($f->path, $f->name);
    }

    public function reset(Request $request)
    {
        $request->session()->put('ai_thread', (string) Str::uuid());
        return redirect()->route('ai.index');
    }

    private function thread(Request $request): string
    {
        return $request->session()->get('ai_thread') ?? tap((string) Str::uuid(), fn ($t) => $request->session()->put('ai_thread', $t));
    }

    private function payload(AiMessage $m): array
    {
        return [
            'role' => $m->role, 'content' => $m->content,
            'tables' => $m->meta['tables'] ?? [], 'sources' => $m->meta['sources'] ?? [],
            'files' => collect($m->meta['files'] ?? [])->map(fn ($f) => $f + ['url' => route('ai.file', $f['id'])])->all(),
            'time' => $m->created_at?->format('H:i'),
        ];
    }
}
