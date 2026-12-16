<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A call recording uploaded to the Voice Log section on Lead Details
 * (NFS). Stored on the private disk under lead-voice-logs/{lead id}
 * and only ever streamed through LeadVoiceLogController::show().
 */
class LeadVoiceLog extends Model
{
    public const DISK = 'local';

    /**
     * Extensions accepted on upload, and the Content-Type each is
     * served with - taken from this list, never from the client, so a
     * file can only ever be played as audio.
     */
    public const MIME_TYPES = [
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'm4a' => 'audio/mp4',
        'aac' => 'audio/aac',
        'ogg' => 'audio/ogg',
        'oga' => 'audio/ogg',
        'opus' => 'audio/ogg',
        'webm' => 'audio/webm',
    ];

    protected $fillable = ['lead_id', 'uploaded_by', 'original_name', 'file_path', 'file_type', 'file_size'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * The stream URL used as the <audio> source.
     */
    public function getUrlAttribute(): string
    {
        return route('lead-voice-logs.show', $this);
    }

    public function contentType(): string
    {
        $extension = strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));

        return self::MIME_TYPES[$extension] ?? 'application/octet-stream';
    }

    /**
     * "245 KB" / "1.4 MB" - same format as the Contract section.
     */
    public function getSizeLabelAttribute(): string
    {
        $kb = (int) $this->file_size / 1024;

        return $kb < 1024 ? round($kb) . ' KB' : number_format($kb / 1024, 1) . ' MB';
    }
}
