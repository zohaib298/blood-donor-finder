<?php

namespace App\Support;

use App\Models\Donor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Messages between one visitor and the donors they wrote to.
 *
 * Kept in the visitor's own encrypted cookie, like everything else they enter.
 * Donors are made up, so their side is worked out from the clock: an answer
 * arrives a few seconds after each message.
 */
class Chats
{
    private const COOKIE = 'bdf_chats';

    /** Browsers drop cookies over 4 KB, and encryption makes the text about 1.8 times longer. */
    private const MAX_BYTES = 1900;

    public const MAX_MESSAGES = 3;

    private const ANSWER_SECONDS = 6;

    private const YES = ['Yes, I can come. I have shared my number, call me when you are ready.', 'Yes, I can help. Call or WhatsApp me with the ward number.', 'Of course. I have shared my number, call me and I will leave.'];

    private const NO = ['Sorry, I am out of the city. I hope you find someone soon.', 'I have a fever, so I cannot give now. Please ask someone else.', 'I cannot leave work, sorry. I hope the patient gets well soon.'];

    private const LATER = ['Okay, noted. See you at the hospital.', 'Okay. I will keep my phone on.'];

    /** @var array<string, array{g: string, p: string, y: int, m: list<array{0: int, 1: string}>}> newest last */
    private array $threads = [];

    public static function fromRequest(Request $http): self
    {
        $me = new self;
        foreach ((array) json_decode((string) $http->cookie(self::COOKIE), true) as $key => $t) {
            if (is_array($t) && isset($t['g'], $t['p'], $t['y'], $t['m'][0][1]) && Place::parse($t['p'])) {
                $me->threads[(string) $key] = $t;
            }
        }

        return $me;
    }

    public function has(string $key): bool
    {
        return isset($this->threads[$key]);
    }

    public function isEmpty(): bool
    {
        return ! $this->threads;
    }

    /** @return list<string> donor keys, latest conversation first */
    public function keys(): array
    {
        return array_map('strval', array_reverse(array_keys($this->threads)));
    }

    public function group(string $key): ?string
    {
        return $this->threads[$key]['g'] ?? null;
    }

    public function place(string $key): ?Place
    {
        return Place::parse($this->threads[$key]['p'] ?? null);
    }

    /** Whether the donor agrees is settled when the conversation starts. */
    public function send(Donor $donor, string $group, Place $place, string $text, bool $agrees): void
    {
        $thread = $this->threads[$donor->key] ?? ['g' => $group, 'p' => $place->value(), 'y' => (int) $agrees, 'm' => []];
        $thread['m'][] = [now()->timestamp, mb_strcut($text, 0, 500)];
        unset($this->threads[$donor->key]);
        $this->threads[$donor->key] = $thread;

        while (count($this->threads) > 1 && strlen($this->json()) > self::MAX_BYTES) {
            unset($this->threads[array_key_first($this->threads)]);
        }
        Cookie::queue(self::COOKIE, $this->json(), 60 * 24);
    }

    /** @return list<array{mine: bool, text: string}> everything said so far, oldest first */
    public function messages(Donor $donor): array
    {
        $out = [];
        foreach ($this->threads[$donor->key]['m'] ?? [] as $i => [$at, $text]) {
            $out[] = ['mine' => true, 'text' => $text];
            if ($at + self::ANSWER_SECONDS <= now()->timestamp) {
                $lines = $i ? self::LATER : ($this->threads[$donor->key]['y'] ? self::YES : self::NO);
                $out[] = ['mine' => false, 'text' => $lines[$i ? ($i - 1) % count($lines) : crc32($donor->key) % count($lines)]];
            }
        }

        return $out;
    }

    /** True while the donor has not answered the last message yet. */
    public function isWaiting(string $key): bool
    {
        $last = $this->has($key) ? $this->threads[$key]['m'][count($this->threads[$key]['m']) - 1] : null;

        return $last && $last[0] + self::ANSWER_SECONDS > now()->timestamp;
    }

    public function agreed(string $key): bool
    {
        $t = $this->threads[$key] ?? null;

        return $t && $t['y'] && $t['m'][0][0] + self::ANSWER_SECONDS <= now()->timestamp;
    }

    public function canWrite(string $key): bool
    {
        return ! $this->has($key) || ($this->agreed($key) && ! $this->isWaiting($key) && count($this->threads[$key]['m']) < self::MAX_MESSAGES);
    }

    private function json(): string
    {
        return json_encode($this->threads, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT);
    }
}
