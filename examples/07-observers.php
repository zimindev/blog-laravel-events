<?php

final class PostObserver
{
    public function saved(Post $post): void
    {
        Cache::forget("post.$post->slug");
    }

    public function deleted(Post $post): void
    {
        Storage::disk('public')->delete($post->cover);
    }
}
