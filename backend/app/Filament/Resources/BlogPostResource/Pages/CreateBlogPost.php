<?php

namespace App\Filament\Resources\BlogPostResource\Pages;

use App\Filament\Resources\BlogPostResource;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateBlogPost extends CreateRecord
{
    protected static string $resource = BlogPostResource::class;

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Blog post created')
            ->body('Your blog post is now saved. Click below to view it live on the storefront.')
            ->actions([
                NotificationAction::make('view_post')
                    ->label('View Post')
                    ->url(BlogPostResource::storefrontUrl($this->record), shouldOpenInNewTab: true)
                    ->button(),
            ]);
    }
}
