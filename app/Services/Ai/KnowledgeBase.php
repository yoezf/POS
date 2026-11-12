<?php

namespace App\Services\Ai;

use Illuminate\Support\Str;

/**
 * What the assistant may say about the system itself: a written guide (resources/ai/pengetahuan.md) plus
 * the package and permission tables read live from config, so those never drift from the code. Search is
 * plain keyword scoring; when nothing matches, the tool says so and the assistant must not guess.
 */
class KnowledgeBase
{
    private const STOP = ['yang', 'dan', 'untuk', 'apa', 'apakah', 'bagaimana', 'cara', 'kenapa', 'mengapa', 'dengan', 'dari', 'ini', 'itu', 'bisa',
        'saya', 'kita', 'ada', 'atau', 'pada', 'dalam', 'di', 'ke', 'agar', 'supaya', 'sistem', 'aplikasi', 'tolong', 'jelaskan', 'fitur', 'menu'];

    /** @return list<array{title: string, body: string}> */
    public function sections(): array
    {
        $md = (string) @file_get_contents(resource_path('ai/pengetahuan.md'));
        $out = [];
        foreach (preg_split('/^## /m', $md, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $block) {
            [$title, $body] = array_pad(explode("\n", $block, 2), 2, '');
            if (trim($title) !== '' && trim($body) !== '') {
                $out[] = ['title' => trim($title), 'body' => trim($body)];
            }
        }
        return array_merge($out, $this->fromConfig());
    }

    /** @return list<array{title: string, body: string}> best matches first, at most $limit */
    public function search(string $query, int $limit = 3): array
    {
        $words = collect(preg_split('/[^\p{L}\p{N}]+/u', Str::lower($query), -1, PREG_SPLIT_NO_EMPTY))
            ->reject(fn ($w) => mb_strlen($w) < 3 || in_array($w, self::STOP, true))->unique()->values();
        if ($words->isEmpty()) {
            return [];
        }

        return collect($this->sections())->map(function ($s) use ($words) {
            $title = Str::lower($s['title']);
            $body = Str::lower($s['body']);
            $score = 0;
            foreach ($words as $w) {
                $stem = mb_strlen($w) > 5 ? mb_substr($w, 0, mb_strlen($w) - 1) : $w;   // "membatalkan" still finds "batalkan"
                $score += 4 * substr_count($title, $stem) + min(3, substr_count($body, $stem));
            }
            return $s + ['score' => $score];
        })->filter(fn ($s) => $s['score'] > 0)->sortByDesc('score')->take($limit)
            ->map(fn ($s) => ['title' => $s['title'], 'body' => Str::limit($s['body'], 1800, '...')])->values()->all();
    }

    /** The package table and the permission list, straight from config. */
    private function fromConfig(): array
    {
        $plans = config('pos.plans');
        $label = fn ($key) => $plans[$key]['label'] ?? $key;

        $lines = [];
        foreach ($plans as $key => $p) {
            $lines[] = "Paket {$p['label']}: " . ($p['outlets'] === null ? 'outlet sesuai lisensi' : $p['outlets'] . ' outlet') . ', ' . ($p['users'] === null ? 'pengguna tanpa batas' : $p['users'] . ' pengguna') . '.';
        }
        $lines[] = 'Fitur dan paket terendah yang punya fitur itu (fitur yang tidak disebut ada di semua paket, termasuk Gratis):';
        foreach (config('pos.features') as $feature) {
            $lines[] = '- ' . $feature[1] . ': paket ' . $label($feature[0]) . ' ke atas.';
        }

        $perms = [];
        foreach (config('pos.permissions') as $group => $items) {
            $perms[] = $group . ': ' . implode('; ', array_values($items)) . '.';
        }
        $roles = [];
        foreach (config('pos.roles') as $name => $granted) {
            $roles[] = $name . ': ' . ($granted === '*' ? 'semua izin' : implode(', ', $granted)) . '.';
        }

        return [
            ['title' => 'Tabel paket dan fitur', 'body' => implode("\n", $lines)],
            ['title' => 'Daftar izin dan peran bawaan', 'body' => "Izin per kelompok:\n" . implode("\n", $perms) . "\n\nIzin bawaan tiap peran (kode izin):\n" . implode("\n", $roles)],
        ];
    }
}
