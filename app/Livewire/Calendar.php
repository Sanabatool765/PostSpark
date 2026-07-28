<?php

namespace App\Livewire;

use App\Models\SavedPost;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Calendar')]
class Calendar extends Component
{
    public int $year;
    public int $month;
    public ?string $selectedDate = null;

    // "Schedule New Post" modal
    public bool $showModal = false;
    public string $modalStep = 'source'; // source | pick_post | pick_datetime
    public string $postSearch = '';
    public ?int $selectedPostId = null;
    public string $scheduleDate = '';

    // Inline edit, within the day-detail panel
    public ?int $editingPostId = null;
    public string $editText = '';

    public array $platformChipClasses = [
        'instagram' => 'bg-gradient-to-br from-pink-500 to-purple-500 text-white',
        'linkedin' => 'bg-blue-600 text-white',
        'twitter' => 'bg-gray-900 text-white',
        'facebook' => 'bg-blue-700 text-white',
    ];

    public function mount()
    {
        $this->year = (int) now()->format('Y');
        $this->month = (int) now()->format('n');
    }

    public function previousMonth()
    {
        $date = Carbon::create($this->year, $this->month, 1)->subMonth();
        $this->year = $date->year;
        $this->month = $date->month;
        $this->selectedDate = null;
    }

    public function nextMonth()
    {
        $date = Carbon::create($this->year, $this->month, 1)->addMonth();
        $this->year = $date->year;
        $this->month = $date->month;
        $this->selectedDate = null;
    }

    public function goToToday()
    {
        $this->year = (int) now()->format('Y');
        $this->month = (int) now()->format('n');
        $this->selectedDate = now()->format('Y-m-d');
    }

    public function selectDate(string $date)
    {
        $this->selectedDate = $this->selectedDate === $date ? null : $date;
        $this->editingPostId = null;
    }

    private function monthPosts()
    {
        $start = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();

        return SavedPost::where('user_id', auth()->id())
            ->whereBetween('scheduled_at', [$start, $end])
            ->orderBy('scheduled_at')
            ->get()
            ->groupBy(fn ($post) => $post->scheduled_at->format('Y-m-d'));
    }

    // ===== "Schedule New Post" modal =====

    public function openScheduleModal()
    {
        $this->showModal = true;
        $this->modalStep = 'source';
        $this->postSearch = '';
        $this->selectedPostId = null;
        $this->scheduleDate = $this->selectedDate ? $this->selectedDate.'T12:00' : '';
    }

    public function closeScheduleModal()
    {
        $this->reset(['showModal', 'modalStep', 'postSearch', 'selectedPostId', 'scheduleDate']);
    }

    public function chooseSavedPostsSource()
    {
        $this->modalStep = 'pick_post';
    }

    public function pickPost(int $postId)
    {
        $this->selectedPostId = $postId;
        $this->modalStep = 'pick_datetime';
    }

    public function backToPostList()
    {
        $this->modalStep = 'pick_post';
    }

    public function confirmSchedule()
    {
        $this->validate([
            'scheduleDate' => 'required|date|after:now',
        ]);

        SavedPost::where('user_id', auth()->id())
            ->where('id', $this->selectedPostId)
            ->update([
                'scheduled_at' => Carbon::parse($this->scheduleDate),
                'status' => 'scheduled',
            ]);

        $scheduledDate = Carbon::parse($this->scheduleDate)->format('Y-m-d');
        $this->closeScheduleModal();
        $this->selectedDate = $scheduledDate;
    }

    #[Computed]
    public function pickablePosts()
    {
        return SavedPost::where('user_id', auth()->id())
            ->when($this->postSearch !== '', fn ($q) => $q->where('post_text', 'like', '%'.$this->postSearch.'%'))
            ->latest()
            ->limit(20)
            ->get();
    }

    #[Computed]
    public function selectedPost()
    {
        return $this->selectedPostId
            ? SavedPost::where('user_id', auth()->id())->find($this->selectedPostId)
            : null;
    }

    // ===== Per-post actions (day-detail panel) =====

    public function unschedulePost(int $id)
    {
        SavedPost::where('user_id', auth()->id())
            ->where('id', $id)
            ->update(['scheduled_at' => null, 'status' => 'draft']);
    }

    public function startEditPost(int $id)
    {
        $post = SavedPost::where('user_id', auth()->id())->find($id);

        if (! $post) {
            return;
        }

        $this->editingPostId = $id;
        $this->editText = $post->post_text;
    }

    public function saveEditPost()
    {
        SavedPost::where('user_id', auth()->id())
            ->where('id', $this->editingPostId)
            ->update(['post_text' => $this->editText]);

        $this->editingPostId = null;
        $this->editText = '';
    }

    public function cancelEditPost()
    {
        $this->editingPostId = null;
        $this->editText = '';
    }

    public function exportPost(int $id)
    {
        $post = SavedPost::where('user_id', auth()->id())->where('id', $id)->first();

        if (! $post) {
            return;
        }

        $content = $post->post_text."\n\n".$post->hashtags;

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, 'postspark-post-'.$post->id.'.txt');
    }

    public function render()
    {
        $firstOfMonth = Carbon::create($this->year, $this->month, 1);
        $daysInMonth = $firstOfMonth->daysInMonth;
        $startWeekday = $firstOfMonth->dayOfWeek; // 0 (Sun) - 6 (Sat)

        $postsByDate = $this->monthPosts();

        $weeks = [];
        $day = 1 - $startWeekday;

        while ($day <= $daysInMonth) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                if ($day < 1 || $day > $daysInMonth) {
                    $week[] = null;
                } else {
                    $date = Carbon::create($this->year, $this->month, $day)->format('Y-m-d');
                    $week[] = [
                        'day' => $day,
                        'date' => $date,
                        'posts' => $postsByDate->get($date, collect()),
                    ];
                }

                $day++;
            }

            $weeks[] = $week;
        }

        return view('livewire.calendar', [
            'weeks' => $weeks,
            'monthLabel' => $firstOfMonth->format('F Y'),
            'today' => now()->format('Y-m-d'),
            'selectedDayPosts' => $this->selectedDate ? $postsByDate->get($this->selectedDate, collect()) : collect(),
            'monthPostsByDate' => $postsByDate->sortKeys(),
        ]);
    }
}
