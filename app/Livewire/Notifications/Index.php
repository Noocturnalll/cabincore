<?php

namespace App\Livewire\Notifications;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $domainFilter = 'all'; // all, unread, training, documents, workforce

    public function setDomainFilter(string $filter): void
    {
        $this->domainFilter = in_array($filter, ['all', 'unread', 'training', 'documents', 'workforce'], true)
            ? $filter
            : 'all';
        $this->resetPage();
    }

    public function markAsRead(string $id): void
    {
        $notification = auth()->user()->notifications()->find($id);
        if ($notification) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'All notifications have been marked as read.']);
    }

    public function render()
    {
        $query = auth()->user()->notifications()
            ->when($this->domainFilter === 'unread', fn (Builder $q) => $q->whereNull('read_at'))
            ->when($this->domainFilter === 'training', function (Builder $q): void {
                $q->where(function (Builder $sub): void {
                    $sub->where('data->domain', 'training')
                        ->orWhere('data->title', 'like', '%Training%');
                });
            })
            ->when($this->domainFilter === 'documents', function (Builder $q): void {
                $q->where(function (Builder $sub): void {
                    $sub->where('data->domain', 'documents')
                        ->orWhere('data->title', 'like', '%Dokumen%')
                        ->orWhere('data->title', 'like', '%PAS%')
                        ->orWhere('data->title', 'like', '%Contract%')
                        ->orWhere('data->title', 'like', '%ID Card%');
                });
            })
            ->when($this->domainFilter === 'workforce', function (Builder $q): void {
                $q->where(function (Builder $sub): void {
                    $sub->where('data->domain', 'workforce')
                        ->orWhere('data->title', 'like', '%Roster%')
                        ->orWhere('data->title', 'like', '%SPD%')
                        ->orWhere('data->title', 'like', '%Assessment%');
                });
            });

        $notifications = $query->scrollPaginate(25);
        $unreadCount = auth()->user()->unreadNotifications()->count();

        $urlResolver = static function (array $data): ?string {
            $directUrl = $data['url'] ?? null;
            if (is_string($directUrl) && trim($directUrl) !== '') {
                return $directUrl;
            }

            $routeName = $data['route'] ?? null;
            if (! is_string($routeName) || $routeName === '' || ! Route::has($routeName)) {
                return null;
            }

            return route($routeName);
        };

        return view('livewire.notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'urlResolver' => $urlResolver,
        ])->layout('components.layouts.app', ['title' => 'Notification Center']);
    }
}
