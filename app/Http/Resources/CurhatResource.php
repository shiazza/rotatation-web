<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurhatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this['id'],
            'content' => $this['content'],
            'category' => $this['category'],
            'author_name' => $this->maskName(),
            'is_anonymous' => (bool) ($this['is_anonymous'] ?? false),
            'likes_count' => (int) ($this['likes_count'] ?? 0),
            'created_at' => $this['created_at'],
        ];
    }

    protected function maskName(): string
    {
        if (isset($this['is_anonymous']) && filter_var($this['is_anonymous'], FILTER_VALIDATE_BOOLEAN)) {
            return "Someone";
        }

        // If not anonymous, we need the user's name.
        // If 'author_name' is stored in the curhat document, use it.
        // Otherwise we'd need to fetch user, but resource shouldn't do DB queries if possible.
        // I'll assume 'author_name' is passed or available.
        // If not available, fallback to "User".
        return $this['author_name'] ?? "User";
    }
}
