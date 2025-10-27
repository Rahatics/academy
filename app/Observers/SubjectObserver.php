<?php

namespace App\Observers;

use App\Models\Subject;
use Illuminate\Support\Facades\Cache;

class SubjectObserver
{
    /**
     * Handle the Subject "created" event.
     */
    public function created(Subject $subject): void
    {
        // Clear subject cache when subjects are updated
        Cache::forget('active_subjects_list');
    }

    /**
     * Handle the Subject "updated" event.
     */
    public function updated(Subject $subject): void
    {
        // Clear subject cache when subjects are updated
        Cache::forget('active_subjects_list');
    }

    /**
     * Handle the Subject "deleted" event.
     */
    public function deleted(Subject $subject): void
    {
        // Clear subject cache when subjects are deleted
        Cache::forget('active_subjects_list');
    }

    /**
     * Handle the Subject "restored" event.
     */
    public function restored(Subject $subject): void
    {
        // Clear subject cache when subjects are restored
        Cache::forget('active_subjects_list');
    }
}