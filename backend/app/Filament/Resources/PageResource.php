<?php

namespace App\Filament\Resources;

use App\Enums\PageFooterGroup;
use App\Filament\Resources\PageResource\Pages;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Content & CMS';
    protected static ?string $navigationLabel = 'Dynamic Pages (CMS)';
    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_pages'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Page')->tabs([
                Forms\Components\Tabs\Tab::make('Content')->schema([
                    Forms\Components\TextInput::make('title')->required()->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug($state))),
                    Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
                    Forms\Components\Select::make('footer_group')->options(collect(PageFooterGroup::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))->required(),
                    Forms\Components\Select::make('template')->options([
                        'default' => 'Standard Page',
                        'order_tracking' => 'Order Tracking',
                        'blog_redirect' => 'Blog Link',
                        'contact_us' => 'Contact Us Form + Showrooms',
                        'complaint_advice' => 'Complaint / Advice Form',
                        'corporate' => 'Corporate Inquiry Form',
                        'faqs' => 'FAQs Accordion + Schema',
                    ])->default('default'),
                    Forms\Components\Select::make('status')->options(['published' => 'Published', 'draft' => 'Draft'])->default('published'),
                    Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
                    Forms\Components\RichEditor::make('content')->columnSpanFull(),
                ])->columns(2),
                Forms\Components\Tabs\Tab::make('SEO Meta')->schema([
                    Forms\Components\Group::make()->relationship('seoMeta')->schema([
                        Forms\Components\TextInput::make('meta_title')->maxLength(65),
                        Forms\Components\Textarea::make('meta_description')->maxLength(165),
                        Forms\Components\TextInput::make('focus_keywords'),
                        Forms\Components\Toggle::make('is_indexable')->default(true),
                    ])->columns(2),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('slug')->searchable(),
                Tables\Columns\TextColumn::make('footer_group')->badge(),
                Tables\Columns\TextColumn::make('template')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'published' ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('footer_group')->options(collect(PageFooterGroup::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
