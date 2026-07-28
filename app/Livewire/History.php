<?php

namespace App\Livewire;

use App\Models\Generation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

#[Layout('layouts.dashboard')]
#[Title('History')]
class History extends Component
{
    use WithPagination;

    public ?int $openId = null;

    #[Url]
    public string $platformFilter = 'all';

    #[Url]
    public string $dateFilter = 'all'; // all | 7 | 30

    public array $platformOptions = ['instagram', 'linkedin', 'twitter', 'facebook'];

    public function toggle(int $id)
    {
        $this->openId = $this->openId === $id ? null : $id;
    }

    public function setPlatformFilter(string $platform)
    {
        $this->platformFilter = in_array($platform, $this->platformOptions, true) ? $platform : 'all';
        $this->resetPage();
    }

    public function setDateFilter(string $filter)
    {
        $this->dateFilter = in_array($filter, ['7', '30'], true) ? $filter : 'all';
        $this->resetPage();
    }

    public function deleteGeneration(int $id)
    {
        Generation::where('user_id', auth()->id())
            ->where('id', $id)
            ->delete();
    }

    private function filteredQuery()
    {
        return Generation::where('user_id', auth()->id())
            ->when($this->platformFilter !== 'all', fn ($q) => $q->where('platform', $this->platformFilter))
            ->when($this->dateFilter !== 'all', fn ($q) => $q->where('created_at', '>=', now()->subDays((int) $this->dateFilter)));
    }

    public function exportCsv()
    {
        $generations = $this->filteredQuery()
            ->with('variations')
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($generations) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Topic', 'Tone', 'Platform', 'Post Text', 'Hashtags', 'Character Count', 'Created At']);

            foreach ($generations as $generation) {
                foreach ($generation->variations as $variation) {
                    fputcsv($handle, [
                        $generation->topic,
                        $generation->tone,
                        $generation->platform,
                        $variation->post_text,
                        $variation->hashtags,
                        $variation->character_count,
                        $generation->created_at->format('Y-m-d H:i:s'),
                    ]);
                }
            }

            fclose($handle);
        }, 'postspark-history-'.now()->format('Y-m-d').'.csv');
    }

    public function exportDocx()
    {
        $generations = $this->filteredQuery()
            ->with('variations')
            ->latest()
            ->get();

        $phpWord = new PhpWord();

        $titleStyle = ['bold' => true, 'size' => 22, 'color' => 'BE123C', 'name' => 'Calibri'];
        $subtitleStyle = ['size' => 10, 'color' => '6B7280', 'italic' => true, 'name' => 'Calibri'];
        $summaryStyle = ['size' => 11, 'color' => '374151', 'name' => 'Calibri'];
        $platformStyle = ['bold' => true, 'size' => 13, 'color' => '111827', 'name' => 'Calibri'];
        $metaLabelStyle = ['size' => 9, 'color' => '9CA3AF', 'name' => 'Calibri'];
        $metaValueStyle = ['size' => 9, 'color' => '4B5563', 'name' => 'Calibri'];
        $statusCompletedStyle = ['bold' => true, 'size' => 9, 'color' => '15803D', 'name' => 'Calibri'];
        $statusFailedStyle = ['bold' => true, 'size' => 9, 'color' => 'B91C1C', 'name' => 'Calibri'];
        $statusOtherStyle = ['bold' => true, 'size' => 9, 'color' => '92400E', 'name' => 'Calibri'];
        $variationLabelStyle = ['bold' => true, 'size' => 8, 'color' => 'A8A29E', 'name' => 'Calibri'];
        $captionStyle = ['size' => 11, 'color' => '1F2937', 'name' => 'Calibri'];
        $hashtagStyle = ['size' => 10, 'italic' => true, 'color' => 'BE123C', 'name' => 'Calibri'];
        $dividerStyle = ['borderBottomSize' => 4, 'borderBottomColor' => 'E5E7EB', 'spaceAfter' => 260, 'spaceBefore' => 0];

        $section = $phpWord->addSection([
            'marginTop' => 900,
            'marginBottom' => 900,
            'marginLeft' => 1000,
            'marginRight' => 1000,
        ]);

        $section->addText('PostSpark — Generation History', $titleStyle);
        $section->addText('Exported '.now()->format('F j, Y \a\t g:i A'), $subtitleStyle, ['spaceAfter' => 200]);

        $section->addText(
            sprintf('Total posts exported: %d    |    Filters — %s', $generations->count(), $this->activeFiltersLabel()),
            $summaryStyle,
            ['spaceAfter' => 100, 'spaceBefore' => 0]
        );
        $section->addText('', [], $dividerStyle);

        foreach ($generations as $generation) {
            $section->addText(ucfirst($generation->platform).' · '.ucfirst($generation->tone), $platformStyle, ['spaceAfter' => 60]);

            $statusStyle = match ($generation->status) {
                'completed' => $statusCompletedStyle,
                'failed' => $statusFailedStyle,
                default => $statusOtherStyle,
            };

            $metaRun = $section->addTextRun(['spaceAfter' => 200]);
            $metaRun->addText('Status: ', $metaLabelStyle);
            $metaRun->addText(ucfirst($generation->status).'   ', $statusStyle);
            $metaRun->addText($generation->created_at->format('M j, Y g:i A'), $metaValueStyle);

            if ($generation->status === 'completed' && $generation->variations->isNotEmpty()) {
                $multiple = $generation->variations->count() > 1;

                foreach ($generation->variations as $index => $variation) {
                    if ($multiple) {
                        $section->addText('VARIATION '.($index + 1), $variationLabelStyle, ['spaceAfter' => 40]);
                    }

                    $section->addText($variation->post_text, $captionStyle, ['spaceAfter' => 80, 'lineHeight' => 1.3]);

                    if (trim((string) $variation->hashtags) !== '') {
                        $section->addText($variation->hashtags, $hashtagStyle, ['spaceAfter' => 160]);
                    }
                }
            }

            $section->addText('', [], $dividerStyle);
        }

        $fileName = 'postspark-history-'.now()->format('Y-m-d').'.docx';

        return response()->streamDownload(function () use ($phpWord) {
            IOFactory::createWriter($phpWord, 'Word2007')->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    private function activeFiltersLabel(): string
    {
        $platformLabel = $this->platformFilter === 'all' ? 'All' : ucfirst($this->platformFilter);

        $dateLabel = match ($this->dateFilter) {
            '7' => 'Last 7 Days',
            '30' => 'Last 30 Days',
            default => 'All Time',
        };

        return "Platform: {$platformLabel}, Date: {$dateLabel}";
    }

    public function render()
    {
        $generations = $this->filteredQuery()
            ->with('variations')
            ->latest()
            ->paginate(10);

        return view('livewire.history', [
            'generations' => $generations,
        ]);
    }
}
