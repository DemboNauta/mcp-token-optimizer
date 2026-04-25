<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class McpToolEmbedding extends Model
{
    protected $table = 'mcp_tool_embeddings';

    protected $primaryKey = 'tool_class';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'document' => 'array',
            'embedding' => 'array',
            'embedded_at' => 'datetime',
        ];
    }
}
