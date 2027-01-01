<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlogPostResource\Pages;
use App\Models\BlogPost;
use App\Services\SeoSitemapService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;
    protected static ?string $navigationIcon = 'heroicon-o-newspaper';
    protected static ?string $navigationGroup = 'Content & CMS';
    protected static ?int $navigationSort = 2;

    public static function storefrontUrl(BlogPost $record): string
    {
        $siteUrl = rtrim((string) (app(SeoSitemapService::class)->getConfig()['site_url'] ?? env('FRONTEND_URL', 'http://localhost:3000')), '/');

        return "{$siteUrl}/blog/{$record->slug}";
    }

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasRole('Super Admin') || $u->can('manage_blog'));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Blog Post')->tabs([
                Forms\Components\Tabs\Tab::make('Article')->schema([
                    Forms\Components\TextInput::make('title')->required()->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug($state))),
                    Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
                    Forms\Components\Select::make('blog_category_id')->relationship('category', 'name')->preload()->searchable(),
                    Forms\Components\Select::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])->default('published'),
                    Forms\Components\DateTimePicker::make('published_at')->default(now()),
                    Forms\Components\TextInput::make('featured_image')->label('Featured Image URL'),
                    Forms\Components\Textarea::make('excerpt')->columnSpanFull(),
                    Forms\Components\RichEditor::make('content')->required()->columnSpanFull(),
                    Forms\Components\TagsInput::make('pros')->label('Pros (Bullet list)'),
                    Forms\Components\TagsInput::make('cons')->label('Cons (Bullet list)'),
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
        return $table->columns([
            Tables\Columns\TextColumn::make('title')->searchable()->limit(45)->weight('bold'),
            Tables\Columns\TextColumn::make('category.name')->badge(),
            Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'published' ? 'success' : 'warning'),
            Tables\Columns\TextColumn::make('view_count')->sortable(),
            Tables\Columns\TextColumn::make('published_at')->date('d M Y'),
        ])->actions([
            Tables\Actions\Action::make('view_post')
                ->label('View Post')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('info')
                ->url(fn (BlogPost $record): string => static::storefrontUrl($record))
                ->openUrlInNewTab(),
            Tables\Actions\EditAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBlogPosts::route('/'),
            'create' => Pages\CreateBlogPost::route('/create'),
            'edit' => Pages\EditBlogPost::route('/{record}/edit'),
        ];
    }
}
