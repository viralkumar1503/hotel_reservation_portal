<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\User;
use App\Support\HotelAccess;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Staff chat: one room per hotel the user can access, plus direct messages
 * with active colleagues who share a hotel (administrators reach everyone).
 */
class ChatController extends Controller
{
    private const PAGE_SIZE = 40;

    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $conversations = $this->rooms($user)->concat($this->people($user));
            $channels = $conversations->pluck('channel')->all();

            $latest = ChatMessage::query()
                ->whereIn('id', ChatMessage::query()->selectRaw('MAX(id)')->whereIn('channel', $channels)->groupBy('channel'))
                ->get()
                ->keyBy('channel');

            $unread = ChatMessage::query()
                ->leftJoin('chat_reads', function ($join) use ($user) {
                    $join->on('chat_reads.channel', '=', 'chat_messages.channel')
                        ->where('chat_reads.user_id', '=', $user->id);
                })
                ->whereIn('chat_messages.channel', $channels)
                ->where(fn ($query) => $query->whereNull('chat_messages.user_id')->orWhere('chat_messages.user_id', '!=', $user->id))
                ->whereRaw('chat_messages.id > COALESCE(chat_reads.last_read_id, 0)')
                ->groupBy('chat_messages.channel')
                ->selectRaw('chat_messages.channel, COUNT(*) as total')
                ->pluck('total', 'channel');
        } catch (QueryException $e) {
            return $this->unavailable($e);
        }

        return response()->json([
            'unread' => (int) $unread->sum(),
            'conversations' => $conversations->map(function (array $item) use ($latest, $unread, $user) {
                $last = $latest->get($item['channel']);

                return [
                    'key' => $item['key'],
                    'type' => $item['type'],
                    'name' => $item['name'],
                    'detail' => $item['detail'],
                    'initials' => $item['initials'],
                    'unread' => (int) ($unread[$item['channel']] ?? 0),
                    'last' => $last ? [
                        'id' => $last->id,
                        'body' => mb_substr($last->body, 0, 120),
                        'at' => $last->created_at?->toIso8601String(),
                        'mine' => (int) $last->user_id === (int) $user->id,
                    ] : null,
                ];
            })->values(),
        ]);
    }

    public function messages(Request $request): JsonResponse
    {
        $data = $request->validate([
            'with' => ['required', 'string', 'max:64'],
            'after' => ['nullable', 'integer', 'min:0'],
            'before' => ['nullable', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        $channel = $this->channelFor($user, $data['with']);
        $after = (int) ($data['after'] ?? 0);
        $before = (int) ($data['before'] ?? 0);

        try {
            $query = ChatMessage::query()->with('user:id,name')->where('channel', $channel);

            if ($after > 0) {
                $messages = $query->where('id', '>', $after)->orderBy('id')->limit(200)->get();
                $hasOlder = null;
            } else {
                $messages = $query
                    ->when($before > 0, fn ($q) => $q->where('id', '<', $before))
                    ->orderByDesc('id')
                    ->limit(self::PAGE_SIZE + 1)
                    ->get();
                $hasOlder = $messages->count() > self::PAGE_SIZE;
                $messages = $messages->take(self::PAGE_SIZE)->reverse()->values();
            }

            if ($before === 0 && $messages->isNotEmpty()) {
                $this->markRead($user, $channel, (int) $messages->last()->id);
            }
        } catch (QueryException $e) {
            return $this->unavailable($e);
        }

        return response()->json([
            'has_older' => $hasOlder,
            'messages' => $messages->map(fn (ChatMessage $message) => $this->present($message, $user)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'with' => ['required', 'string', 'max:64'],
            'body' => ['required', 'string', 'max:2000'],
        ]);
        $user = $request->user();
        $channel = $this->channelFor($user, $data['with']);

        try {
            $message = ChatMessage::query()->create([
                'channel' => $channel,
                'user_id' => $user->id,
                'body' => $data['body'],
            ]);
        } catch (QueryException $e) {
            return $this->unavailable($e);
        }

        return response()->json(['message' => $this->present($message->setRelation('user', $user), $user)], 201);
    }

    private function rooms(User $user): Collection
    {
        return HotelAccess::hotels($user)->map(fn ($hotel) => [
            'key' => 'hotel:'.$hotel->id,
            'channel' => 'hotel:'.$hotel->id,
            'type' => 'room',
            'name' => $hotel->name,
            'detail' => 'Everyone assigned to this hotel',
            'initials' => '',
        ])->toBase();
    }

    private function people(User $user): Collection
    {
        return $this->colleagues($user)
            ->with('roles:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (User $person) => [
                'key' => 'user:'.$person->uuid,
                'channel' => $this->directChannel($user, $person),
                'type' => 'person',
                'name' => $person->name,
                'detail' => $person->job_title ?: ($person->roles->first()?->name ?? 'User'),
                'initials' => $person->initials(),
            ])->toBase();
    }

    private function colleagues(User $user)
    {
        $query = User::query()->where('status', 'active')->whereKeyNot($user->id);

        if (HotelAccess::canAccessAllHotels($user)) {
            return $query;
        }

        $hotelIds = HotelAccess::assignedHotelIds($user);

        return $query->where(fn ($q) => $q
            ->whereHas('hotels', fn ($hotels) => $hotels->whereIn('hotels.id', $hotelIds))
            ->orWhereHas('roles', fn ($roles) => $roles->where('name', 'Administrator')));
    }

    /**
     * Turn the key sent by the browser into a channel, or refuse it.
     */
    private function channelFor(User $user, string $key): string
    {
        [$type, $id] = array_pad(explode(':', $key, 2), 2, '');

        if ($type === 'hotel' && HotelAccess::hotels($user)->contains(fn ($hotel) => (string) $hotel->id === $id)) {
            return 'hotel:'.$id;
        }

        if ($type === 'user') {
            $person = $this->colleagues($user)->where('uuid', $id)->first();
            if ($person !== null) {
                return $this->directChannel($user, $person);
            }
        }

        abort(403, 'You do not have access to this conversation.');
    }

    private function directChannel(User $a, User $b): string
    {
        return 'dm:'.min($a->id, $b->id).'-'.max($a->id, $b->id);
    }

    private function markRead(User $user, string $channel, int $messageId): void
    {
        $row = ['user_id' => $user->id, 'channel' => $channel];

        DB::table('chat_reads')->insertOrIgnore($row + ['last_read_id' => 0]);
        DB::table('chat_reads')->where($row)->where('last_read_id', '<', $messageId)->update(['last_read_id' => $messageId]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(ChatMessage $message, User $viewer): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'author' => $message->user?->name ?? 'Former user',
            'mine' => (int) $message->user_id === (int) $viewer->id,
            'at' => $message->created_at?->toIso8601String(),
        ];
    }

    /**
     * The chat tables may not exist yet on a server where only the files were deployed.
     */
    private function unavailable(QueryException $e): JsonResponse
    {
        if ($e->getCode() !== '42S02') {
            throw $e;
        }

        return response()->json(['message' => 'Chat is not set up on this server yet.'], 503);
    }
}
