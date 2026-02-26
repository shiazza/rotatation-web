<?php

namespace Tests\Feature;

use App\Http\Resources\CurhatResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class MentalHealthTest extends TestCase
{
    public function test_curhat_resource_masks_author_name_when_anonymous()
    {
        // 1. Arrange
        $curhatData = [
            'id' => 'curhat-123',
            'content' => 'Ini curhatan rahasia',
            'category' => 'Anxiety',
            'is_anonymous' => true,
            'author_name' => 'Budi Santoso', // Nama asli
            'likes_count' => 5,
            'created_at' => time()
        ];

        // 2. Act
        $resource = new CurhatResource($curhatData);
        $result = $resource->resolve(Request::create('/'));

        // 3. Assert
        $this->assertEquals('Someone', $result['author_name']);
        $this->assertTrue($result['is_anonymous']);
        $this->assertEquals('Ini curhatan rahasia', $result['content']);
    }

    public function test_curhat_resource_shows_author_name_when_not_anonymous()
    {
        // 1. Arrange
        $curhatData = [
            'id' => 'curhat-456',
            'content' => 'Ini curhatan publik',
            'category' => 'General',
            'is_anonymous' => false,
            'author_name' => 'Siti Aminah', // Nama asli
            'likes_count' => 10,
            'created_at' => time()
        ];

        // 2. Act
        $resource = new CurhatResource($curhatData);
        $result = $resource->resolve(Request::create('/'));

        // 3. Assert
        $this->assertEquals('Siti Aminah', $result['author_name']);
        $this->assertFalse($result['is_anonymous']);
        $this->assertEquals('Ini curhatan publik', $result['content']);
    }

    public function test_curhat_resource_handles_missing_anonymous_field()
    {
        // 1. Arrange
        // Assume default is false (not anonymous)
        $curhatData = [
            'id' => 'curhat-789',
            'content' => 'Curhatan tanpa field',
            'category' => 'General',
            // 'is_anonymous' missing
            'author_name' => 'Joko',
            'likes_count' => 0,
            'created_at' => time()
        ];

        // 2. Act
        $resource = new CurhatResource($curhatData);
        $result = $resource->resolve(Request::create('/'));

        // 3. Assert
        $this->assertEquals('Joko', $result['author_name']);
        $this->assertFalse($result['is_anonymous']);
    }
}
