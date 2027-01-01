<?php

namespace App\Filament\Pages;

use App\Jobs\RunAiMarketingAgentJob;
use App\Models\District;
use App\Models\IntegrationSetting;
use App\Models\Product;
use App\Models\SmsCampaign;
use App\Services\AI\BanglaMarketingAgentService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class AiMarketingAgentPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';
    protected static ?string $navigationGroup = 'Marketing & Comms';
    protected static ?string $navigationLabel = 'Bangla AI Marketing Agent';
    protected static ?string $title = 'Bangla AI Marketing Agent (Auto Copywriter & Sender)';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.ai-marketing-agent-page';

    public ?array $configData = [];

    // Campaign / preview state
    public string $campaignTitle = '';
    public string $campaignBrief = 'নতুন ফ্ল্যাশ সেল শুরু হয়েছে! স্মার্টফোন ও ইয়ারবাডসে আকর্ষণীয় ছাড় ও ফ্রি ডেলিভারি সুবিধা।';
    public string $audience = 'all';
    public ?int $districtId = null;
    public ?int $productId = null;
    public string $channel = 'sms';
    public string $sampleCustomerName = 'রাহিম';
    public ?string $previewMessage = null;
    public ?string $previewMeta = null;

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_marketing_sms') || $u->can('manage_integrations'));
    }

    public function mount(): void
    {
        $row = IntegrationSetting::where('key', 'ai_marketing_agent')->first();
        $creds = $row?->credentials ?? [];
        $settings = $row?->settings ?? [];

        $this->configData = [
            'is_enabled' => (bool) ($row?->is_enabled ?? false),
            'provider' => $settings['provider'] ?? 'gemini',
            'model' => $settings['model'] ?? 'gemini-2.0-flash',
            'gemini_api_key' => $creds['gemini_api_key'] ?? '',
            'openai_api_key' => $creds['openai_api_key'] ?? '',
            'channel' => $settings['channel'] ?? 'sms',
            'tone' => $settings['tone'] ?? 'friendly',
            'max_length' => (int) ($settings['max_length'] ?? 220),
            'store_link' => $settings['store_link'] ?? env('FRONTEND_URL', 'http://localhost:3000'),
            'system_prompt' => $settings['system_prompt'] ?? 'আপনি একটি বিশ্বস্ত বাংলাদেশি ই-কমার্স শপের স্মার্ট মার্কেটিং এজেন্ট। সবসময় শুদ্ধ, আকর্ষণীয় ও সংক্ষিপ্ত বাংলায় (বাংলা হরফে) কাস্টমারের জন্য পার্সোনালাইজড অফার মেসেজ লিখুন।',
        ];
        $this->channel = $this->configData['channel'];
        $this->form->fill($this->configData);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('AI Agent API Keys & Controls')
                    ->description('Toggle the agent ON/OFF and store your Gemini or OpenAI API keys encrypted in the database.')
                    ->schema([
                        Forms\Components\Toggle::make('is_enabled')
                            ->label('Enable Bangla AI Marketing Agent (ON / OFF)')
                            ->columnSpanFull(),
                        Forms\Components\Select::make('provider')
                            ->label('Active AI Provider')
                            ->options([
                                'gemini' => 'Google Gemini',
                                'openai' => 'OpenAI (ChatGPT)',
                            ])
                            ->live()
                            ->required(),
                        Forms\Components\Select::make('model')
                            ->label('AI Model')
                            ->options([
                                'gemini-2.0-flash' => 'Gemini 2.0 Flash (Fast & Cheap)',
                                'gemini-1.5-flash' => 'Gemini 1.5 Flash',
                                'gpt-4o-mini' => 'OpenAI GPT-4o Mini (Fast & Cheap)',
                                'gpt-4o' => 'OpenAI GPT-4o',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('gemini_api_key')
                            ->label('Google Gemini API Key (Encrypted)')
                            ->password()
                            ->revealable()
                            ->placeholder('AIza...'),
                        Forms\Components\TextInput::make('openai_api_key')
                            ->label('OpenAI API Key (Encrypted)')
                            ->password()
                            ->revealable()
                            ->placeholder('sk-...'),
                        Forms\Components\Select::make('channel')
                            ->label('Default Sending Channel')
                            ->options([
                                'sms' => 'Bangladeshi SMS Gateway',
                                'whatsapp' => 'Meta WhatsApp Cloud API',
                            ])
                            ->required(),
                        Forms\Components\Select::make('tone')
                            ->label('Bangla Writing Tone')
                            ->options([
                                'friendly' => 'বন্ধুত্বপূর্ণ (Friendly)',
                                'urgent' => 'জরুরি অফার (Urgent Flash Sale)',
                                'festive' => 'উৎসব / ঈদ (Festive)',
                                'professional' => 'পেশাদার (Professional)',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('max_length')
                            ->label('Max Message Characters')
                            ->numeric()
                            ->default(220),
                        Forms\Components\TextInput::make('store_link')
                            ->label('Store Link Included in Messages')
                            ->url()
                            ->default(env('FRONTEND_URL', 'http://localhost:3000')),
                        Forms\Components\Textarea::make('system_prompt')
                            ->label('AI Agent System Instructions (Bangla Persona)')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),
            ])
            ->statePath('configData');
    }

    public function saveSettings(): void
    {
        $s = $this->form->getState();

        IntegrationSetting::updateOrCreate(
            ['key' => 'ai_marketing_agent'],
            [
                'group' => 'ai',
                'label' => 'Bangla AI Marketing Agent',
                'is_enabled' => (bool) ($s['is_enabled'] ?? false),
                'is_default' => false,
                'mode' => 'live',
                'credentials' => [
                    'gemini_api_key' => trim((string) ($s['gemini_api_key'] ?? '')),
                    'openai_api_key' => trim((string) ($s['openai_api_key'] ?? '')),
                ],
                'settings' => [
                    'provider' => $s['provider'],
                    'model' => $s['model'],
                    'channel' => $s['channel'],
                    'tone' => $s['tone'],
                    'max_length' => (int) ($s['max_length'] ?? 220),
                    'store_link' => $s['store_link'],
                    'system_prompt' => $s['system_prompt'],
                ],
                'sort_order' => 35,
            ]
        );

        $this->channel = $s['channel'];
        Notification::make()->title('Bangla AI Marketing Agent settings saved (API keys encrypted)!')->success()->send();
    }

    public function generatePreview(BanglaMarketingAgentService $agent): void
    {
        $product = $this->productId ? Product::find($this->productId) : null;
        $res = $agent->generateBanglaMessage(
            $this->campaignBrief,
            $this->sampleCustomerName ?: 'প্রিয় গ্রাহক',
            $product,
            null,
            $this->channel
        );

        $this->previewMessage = $res['message'];
        $source = $res['used_fallback']
            ? 'Fallback Bangla Template (turn ON agent + add API key for live AI writing)'
            : "Written live by {$res['provider']} ({$res['model']})";
        $this->previewMeta = "{$source} • {$res['char_count']} characters";
    }

    public function launchCampaign(): void
    {
        if (trim($this->campaignBrief) === '') {
            Notification::make()->title('Please write an offer / campaign brief first.')->danger()->send();
            return;
        }

        $title = trim($this->campaignTitle) ?: 'AI Bangla Campaign (' . now()->format('d M h:i A') . ')';

        $campaign = SmsCampaign::create([
            'title' => 'AI: ' . $title,
            'provider' => 'ai_' . $this->channel,
            'audience' => $this->audience,
            'district_id' => $this->audience === 'district' ? $this->districtId : null,
            'message' => '[AI Bangla Agent] ' . $this->campaignBrief,
            'status' => 'queued',
            'created_by' => auth()->id(),
        ]);

        RunAiMarketingAgentJob::dispatch($campaign, $this->campaignBrief, $this->channel, $this->productId);

        $this->campaignTitle = '';
        Notification::make()
            ->title("AI Campaign '{$campaign->title}' queued!")
            ->body("Your AI agent is writing personalized Bangla messages and dispatching via " . strtoupper($this->channel) . '.')
            ->success()
            ->send();
    }

    public function getProductsProperty()
    {
        return Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sale_price', 'regular_price']);
    }

    public function getDistrictsProperty()
    {
        return District::orderBy('name')->get(['id', 'name']);
    }

    public function getRecentAiCampaignsProperty()
    {
        return SmsCampaign::where('title', 'like', 'AI:%')->latest()->limit(10)->get();
    }
}
