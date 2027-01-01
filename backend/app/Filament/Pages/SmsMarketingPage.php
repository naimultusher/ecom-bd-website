<?php

namespace App\Filament\Pages;

use App\Jobs\SendBulkSmsCampaignJob;
use App\Models\District;
use App\Models\IntegrationSetting;
use App\Models\SmsCampaign;
use App\Models\SmsTemplate;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SmsMarketingPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationGroup = 'Marketing & Comms';
    protected static ?string $navigationLabel = 'SMS Marketing';
    protected static ?string $title = 'Bulk SMS Marketing Campaigns';
    protected static string $view = 'filament.pages.sms-marketing-page';

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_marketing_sms'));
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Compose Bulk SMS Campaign')->schema([
                    Forms\Components\TextInput::make('title')->required()->placeholder('Eid Flash Sale Blast'),
                    Forms\Components\Select::make('provider')
                        ->label('SMS Gateway')
                        ->options(fn () => IntegrationSetting::where('group', 'sms')->where('is_enabled', true)->pluck('label', 'key'))
                        ->helperText('Uses default enabled Bangladeshi SMS gateway if left blank.'),
                    Forms\Components\Select::make('audience')->options([
                        'all' => 'All Customers (Orders + Signed-Up Users)',
                        'signed_up' => 'Signed-Up Users Only',
                        'district' => 'Specific District',
                        'repeat_buyers' => 'Repeat Buyers (2+ Orders)',
                    ])->default('all')->live()->required(),
                    Forms\Components\Select::make('district_id')
                        ->label('Select District')
                        ->options(District::orderBy('name')->pluck('name', 'id'))
                        ->visible(fn (Forms\Get $get) => $get('audience') === 'district')
                        ->searchable(),
                    Forms\Components\Select::make('template_id')
                        ->label('Load Saved Template (Optional)')
                        ->options(SmsTemplate::where('is_active', true)->pluck('name', 'id'))
                        ->live()
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            if ($state && ($tpl = SmsTemplate::find($state))) {
                                $set('message', $tpl->body);
                            }
                        }),
                    Forms\Components\Textarea::make('message')->required()->rows(4)->columnSpanFull(),
                ])->columns(2),
            ])
            ->statePath('data');
    }

    public function getRecentCampaignsProperty()
    {
        return SmsCampaign::latest()->limit(10)->get();
    }

    public function dispatchCampaign(): void
    {
        $state = $this->form->getState();
        $campaign = SmsCampaign::create([
            'title' => $state['title'],
            'provider' => $state['provider'] ?? null,
            'audience' => $state['audience'],
            'district_id' => $state['district_id'] ?? null,
            'message' => $state['message'],
            'status' => 'queued',
            'created_by' => auth()->id(),
        ]);

        SendBulkSmsCampaignJob::dispatch($campaign);

        $this->form->fill();
        Notification::make()->title("Campaign '{$campaign->title}' queued for delivery!")->success()->send();
    }
}
