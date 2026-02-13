<?php

namespace App\Providers;

use App\Models\Upload;
use App\Models\Summary;
use App\Models\Flashcard;
use App\Models\Folder;
use App\Policies\UploadPolicy;
use App\Policies\SummaryPolicy;
use App\Policies\FlashcardPolicy;
use App\Policies\FolderPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Upload::class => UploadPolicy::class,
        Summary::class => SummaryPolicy::class,
        Flashcard::class => FlashcardPolicy::class,
        Folder::class => FolderPolicy::class,
    ];

    public function boot(): void
    {
    }
}