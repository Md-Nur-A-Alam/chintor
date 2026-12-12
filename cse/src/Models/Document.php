<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A structured guide on CSE Pathway kept as one JSON document, read whole
 * by its page: prep-lecturer, prep-masters, topic-list, planner, notes,
 * materials, masters-documents, jobs-meta and profile.
 */
class Document extends Model
{
    protected $connection = 'cse';

    protected $table = 'cse_documents';

    protected $fillable = ['key', 'data'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    /**
     * The document's data, or the default when it has not been imported.
     *
     * @param  array<string, mixed>  $default
     * @return array<string, mixed>
     */
    public static function read(string $key, array $default = []): array
    {
        return static::query()->where('key', $key)->value('data') ?? $default;
    }
}
