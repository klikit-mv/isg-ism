<?php

namespace App\Services;

use App\Exceptions\ScoutException;
use App\Models\User;

/**
 * The leadership posts offered when recording a leader. A senior post belongs to a troop or group and has no patrol or
 * six; every other post belongs to a patrol or six and has no troop or group.
 */
class LeadershipPostService
{
    public const KEY = 'leadership_posts';

    public function __construct(private SettingsService $settings, private AuditLogService $audit) {}

    /**
     * @return list<array{name: string, senior: bool}>
     */
    public function all(): array
    {
        $stored = json_decode((string) $this->settings->get(self::KEY), true);

        if (! is_array($stored) || $stored === []) {
            return [
                ['name' => 'Patrol Leader', 'senior' => false],
                ['name' => 'Second', 'senior' => false],
                ['name' => 'Troop Leader', 'senior' => true],
                ['name' => 'Group Leader', 'senior' => true],
            ];
        }

        return array_values(array_map(fn (array $post) => ['name' => (string) $post['name'], 'senior' => (bool) ($post['senior'] ?? false)], $stored));
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_column($this->all(), 'name');
    }

    public function isSenior(?string $name): bool
    {
        foreach ($this->all() as $post) {
            if (strcasecmp($post['name'], (string) $name) === 0) {
                return $post['senior'];
            }
        }

        return false;
    }

    public function add(string $name, bool $senior, User $actor): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new ScoutException('Enter a post name.');
        }

        if (in_array(strtolower($name), array_map('strtolower', $this->names()), true)) {
            throw new ScoutException("“{$name}” is already in the list.");
        }

        $this->save([...$this->all(), ['name' => $name, 'senior' => $senior]], $actor);
        $this->audit->record('leadership_post.added', null, ['name' => $name, 'senior' => $senior], $actor);
    }

    public function remove(string $name, User $actor): void
    {
        $remaining = array_values(array_filter($this->all(), fn (array $post) => strcasecmp($post['name'], $name) !== 0));

        if ($remaining === []) {
            throw new ScoutException('Keep at least one post.');
        }

        $this->save($remaining, $actor);
        $this->audit->record('leadership_post.removed', null, ['name' => $name], $actor);
    }

    /**
     * @param  list<array{name: string, senior: bool}>  $posts
     */
    private function save(array $posts, User $actor): void
    {
        $this->settings->set(self::KEY, json_encode($posts, JSON_UNESCAPED_UNICODE), $actor);
    }
}
