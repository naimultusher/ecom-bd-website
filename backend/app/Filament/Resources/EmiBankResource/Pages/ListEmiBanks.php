<?php

namespace App\Filament\Resources\EmiBankResource\Pages;

use App\Filament\Resources\EmiBankResource;
use App\Models\IntegrationSetting;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Cache;

class ListEmiBanks extends ListRecords
{
    protected static string $resource = EmiBankResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('emi_notice')
                ->label('Edit Bangla EMI Notice')
                ->icon('heroicon-o-megaphone')
                ->color('gray')
                ->fillForm(fn () => [
                    'notice_bn' => IntegrationSetting::where('key', 'emi_settings')->first()?->public_config['notice_bn']
                        ?? 'EMI-তে পণ্য নিতে সরাসরি আমাদের শপে এসে যোগাযোগ করুন।',
                ])
                ->form([
                    Forms\Components\Textarea::make('notice_bn')
                        ->label('EMI Shop Visit Notice (Bangla)')
                        ->required()
                        ->rows(3)
                        ->helperText('Shown at the bottom of the EMI popup modal on Single Product pages.'),
                ])
                ->action(function (array $data) {
                    IntegrationSetting::updateOrCreate(
                        ['key' => 'emi_settings'],
                        [
                            'group' => 'store',
                            'label' => 'EMI Shop Visit Notice',
                            'is_enabled' => true,
                            'is_default' => true,
                            'mode' => 'live',
                            'public_config' => ['notice_bn' => $data['notice_bn']],
                            'sort_order' => 4,
                        ]
                    );
                    Cache::forget('emi_banks_public');
                    Notification::make()->title('Bangla EMI Notice saved!')->success()->send();
                }),
            Actions\CreateAction::make()->label('Add EMI Bank'),
        ];
    }
}
