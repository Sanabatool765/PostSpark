<?php

namespace App\Livewire;

use App\Models\SavedPost;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Saved Posts')]
class SavedPosts extends Component
{
    use WithPagination;

    public string $tab = 'all'; // all | scheduled

    public ?int $schedulingId = null;
    public string $scheduleDate = '';

    public function delete(int $id)
    {
        SavedPost::where('user_id', auth()->id())
            ->where('id', $id)
            ->delete();
    }

    public function switchTab(string $tab)
    {
        $this->tab = in_array($tab, ['all', 'scheduled'], true) ? $tab : 'all';
        $this->resetPage();
    }

    public function startSchedule(int $id)
    {
        $post = SavedPost::where('user_id', auth()->id())->find($id);

        if (! $post) {
            return;
        }

        $this->schedulingId = $id;
        $this->scheduleDate = $post->scheduled_at?->format('Y-m-d\TH:i') ?? '';
    }

    public function saveSchedule()
    {
        $this->validate([
            'scheduleDate' => 'required|date|after:now',
        ]);

        SavedPost::where('user_id', auth()->id())
            ->where('id', $this->schedulingId)
            ->update(['scheduled_at' => Carbon::parse($this->scheduleDate), 'status' => 'scheduled']);

        $this->schedulingId = null;
        $this->scheduleDate = '';
    }

    public function cancelSchedule()
    {
        $this->schedulingId = null;
        $this->scheduleDate = '';
    }

    public function clearSchedule(int $id)
    {
        SavedPost::where('user_id', auth()->id())
            ->where('id', $id)
            ->update(['scheduled_at' => null, 'status' => 'draft']);
    }

    public function exportCsv()
    {
        $posts = SavedPost::where('user_id', auth()->id())->latest()->get();

        return response()->streamDownload(function () use ($posts) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Post Text', 'Hashtags', 'Tone', 'Platform', 'Character Count', 'Created At']);

            foreach ($posts as $post) {
                fputcsv($handle, [
                    $post->post_text,
                    $post->hashtags,
                    $post->tone,
                    $post->platform,
                    mb_strlen($post->post_text),
                    $post->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, 'postspark-saved-posts-'.now()->format('Y-m-d').'.csv');
    }

    public function render()
    {
        $query = SavedPost::where('user_id', auth()->id());

        if ($this->tab === 'scheduled') {
            $query->whereNotNull('scheduled_at')->orderBy('scheduled_at');
        } else {
            $query->latest();
        }

        $posts = $query->paginate(10);

        return view('livewire.saved-posts', [
            'posts' => $posts,
        ]);
    }
}
