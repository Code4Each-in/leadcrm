<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadVoiceLog;
use App\Services\LeadLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The Voice Log section on Lead Details (NFS): call recordings are
 * uploaded and played back in the page by Admin, Super Admin, MIS and
 * the Account Manager (LeadPolicy::viewVoiceLogs() / uploadVoiceLog()).
 * Files are kept on the private disk and only served through show().
 */
class LeadVoiceLogController extends Controller
{
    use AuthorizesRequests;

    private const MAX_FILE_KB = 25600; // 25 MB

    private const MAX_FILES = 5;

    /**
     * Streams one recording for the in-page player. A file response
     * (not a stream) so the browser can seek with Range requests.
     */
    public function show(LeadVoiceLog $voiceLog)
    {
        $lead = $voiceLog->lead;

        abort_unless($lead, 404);

        $this->authorize('viewVoiceLogs', $lead);

        $disk = Storage::disk(LeadVoiceLog::DISK);

        abort_unless($disk->exists($voiceLog->file_path), 404);

        return response()->file($disk->path($voiceLog->file_path), [
            'Content-Type' => $voiceLog->contentType(),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Uploads one or more recordings in a single request.
     */
    public function store(Request $request, Lead $lead)
    {
        $this->authorize('uploadVoiceLog', $lead);

        $extensions = implode(',', array_keys(LeadVoiceLog::MIME_TYPES));

        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:' . self::MAX_FILES],
            'files.*' => [
                'file',
                'max:' . self::MAX_FILE_KB,
                'extensions:' . $extensions,
                // Some recorders save audio in an mp4 / webm container, and
                // a bare MP3 can sniff as octet-stream - the extension check
                // above is what pins it to audio.
                'mimetypes:audio/*,video/mp4,video/webm,application/octet-stream',
            ],
        ], [
            'files.required' => 'Please choose at least one recording.',
            'files.max' => 'You can upload up to ' . self::MAX_FILES . ' recordings at a time.',
            'files.*.max' => 'Each recording must be 25 MB or smaller.',
            'files.*.extensions' => 'Recordings must be MP3, WAV, M4A, AAC, OGG, OPUS or WEBM audio files.',
            'files.*.mimetypes' => 'Recordings must be MP3, WAV, M4A, AAC, OGG, OPUS or WEBM audio files.',
        ]);

        $voiceLogs = DB::transaction(function () use ($request, $lead) {
            $voiceLogs = [];

            foreach ($request->file('files') as $file) {
                $extension = strtolower($file->getClientOriginalExtension());

                $voiceLogs[] = LeadVoiceLog::create([
                    'lead_id' => $lead->id,
                    'uploaded_by' => Auth::id(),
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $file->storeAs(
                        'lead-voice-logs/' . $lead->id,
                        Str::random(40) . '.' . $extension,
                        LeadVoiceLog::DISK
                    ),
                    'file_type' => LeadVoiceLog::MIME_TYPES[$extension] ?? $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            LeadLogger::voiceLogsUploaded($lead, $voiceLogs);

            return $voiceLogs;
        });

        $count = count($voiceLogs);

        return response()->json([
            'success' => true,
            'message' => $count === 1
                ? "Voice log uploaded to Lead #{$lead->display_id}."
                : "{$count} voice logs uploaded to Lead #{$lead->display_id}.",
        ]);
    }
}
