<?php

namespace App\Http\Controllers;

use App\Models\RecordedShow;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordingController extends Controller
{
    public function stream(RecordedShow $recordedShow): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($recordedShow->file_path), 404);

        $recordedShow->increment('plays');

        return Storage::disk('public')->response($recordedShow->file_path, $recordedShow->title.'.mp3', [
            'Content-Type' => 'audio/mpeg',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function download(RecordedShow $recordedShow): BinaryFileResponse|StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($recordedShow->file_path), 404);

        $recordedShow->increment('downloads');

        $path = Storage::disk('public')->path($recordedShow->file_path);

        return response()->download($path, \Illuminate\Support\Str::slug($recordedShow->title).'.mp3', [
            'Content-Type' => 'audio/mpeg',
        ]);
    }
}
