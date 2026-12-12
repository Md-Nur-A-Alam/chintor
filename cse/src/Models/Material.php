<?php

namespace Cse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A study file (PDF) kept privately in storage/app/private/cse/materials
 * and served only through the signed-in materials route.
 */
class Material extends Model
{
    public const DIRECTORY = 'cse/materials';

    protected $connection = 'cse';

    protected $table = 'cse_materials';

    protected $fillable = ['folder', 'folder_name', 'folder_name_bn', 'title', 'file_name', 'bytes', 'source', 'added_on'];

    protected function casts(): array
    {
        return [
            'bytes' => 'integer',
            'added_on' => 'date',
        ];
    }

    public function path(): string
    {
        return self::DIRECTORY."/{$this->folder}/{$this->file_name}";
    }

    public function folderLabel(): string
    {
        return app()->getLocale() === 'bn' && $this->folder_name_bn ? $this->folder_name_bn : $this->folder_name;
    }
}
