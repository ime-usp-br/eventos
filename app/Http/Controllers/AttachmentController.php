<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\PrivacyRetentionService;
use Illuminate\Http\Request;
use App\Http\Requests\DownloadAttachmentRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Auth;

class AttachmentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Attachment  $attachment
     * @return \Illuminate\Http\Response
     */
    public function show(Attachment $attachment)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Attachment  $attachment
     * @return \Illuminate\Http\Response
     */
    public function edit(Attachment $attachment)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Attachment  $attachment
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Attachment $attachment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Attachment  $attachment
     * @return \Illuminate\Http\Response
     */
    public function destroy(Attachment $attachment, PrivacyRetentionService $retention)
    {
        if (! Auth::check()) {
            abort(401);
        }

        $eventOwner = optional($attachment->evento)->criador;

        if (! Auth::user()->hasRole(["Administrador", "Moderador"]) and optional($eventOwner)->id != Auth::user()->id) {
            abort(403);
        }

        $retention->deleteAttachment($attachment, false, "user:" . Auth::id());

        return back()->with("alert-success", "Anexo removido");
    }

    public function download(Attachment $attachment)
    {
        Gate::authorize('download', $attachment);

        $disk = Storage::disk('local');
        $path = $this->relativePath($attachment->caminhoArquivo, $disk);

        $tmp = explode(".",$path);

        $ext = !str_contains($attachment->nome, "." . end($tmp)) ? "." . end($tmp) : "";

        return $disk->download($path, $attachment->nome . $ext);
    }

    /**
     * Normaliza caminhos legados absolutos para o caminho relativo do disco.
     */
    private function relativePath(string $path, $disk): string
    {
        $root = rtrim($disk->path(''), "/\\") . DIRECTORY_SEPARATOR;

        if (str_starts_with($path, $root)) {
            $path = substr($path, strlen($root));
        }

        return ltrim($path, "/\\");
    }
}
