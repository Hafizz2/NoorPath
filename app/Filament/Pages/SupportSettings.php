<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Settings → Help & support: the Telegram account and phone number learners
 * see under "Help & support" in the web app and the Android app (and on the
 * forgot-password and delete-account pages). The Android app picks up a
 * change with its next lesson update.
 */
class SupportSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-lifebuoy';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Help & support';

    protected static ?string $title = 'Help & support contacts';

    protected static string $view = 'filament.pages.support-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'support_telegram' => Setting::get('support_telegram', config('cms.support_telegram')),
            'support_phone' => Setting::get('support_phone'),
            'mentors_enabled' => Setting::mentorsEnabled(),
            'chat_enabled' => Setting::chatEnabled(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                TextInput::make('support_telegram')
                    ->label('Telegram username')
                    ->prefix('@')
                    ->helperText('The account learners message for help, without the @ (e.g. rihla_support). Leave empty to hide the Telegram button.')
                    ->regex('/^@?[A-Za-z0-9_]{5,32}$/')
                    ->validationMessages(['regex' => 'A Telegram username has 5–32 letters, numbers or underscores.'])
                    ->maxLength(33),
                TextInput::make('support_phone')
                    ->label('Phone number')
                    ->tel()
                    ->helperText('Shown with a "Call us" button, e.g. 0932018486 or +251 932 018 486. Leave empty to hide it.')
                    ->regex('/^\+?[0-9\s\-()]{7,20}$/')
                    ->maxLength(20),
                Section::make('Features')
                    ->description('Parts of the apps you can switch on or off for everyone.')
                    ->schema([
                        Toggle::make('mentors_enabled')
                            ->label('Show "Find a mentor"')
                            ->helperText('Off: the mentors page and every link to it are hidden in the web app and the phone app. Mentors you added stay saved.'),
                        Toggle::make('chat_enabled')
                            ->label('Show the "Ask Rihla" chat')
                            ->helperText('Off: the chat button opens a plain search of lessons, guides and daily tasks instead of a conversation, in the web app and the phone app.'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        Setting::put('support_telegram', ltrim(trim((string) ($data['support_telegram'] ?? '')), '@'));
        Setting::put('support_phone', trim((string) ($data['support_phone'] ?? '')));
        Setting::put('mentors_enabled', (bool) ($data['mentors_enabled'] ?? false));
        Setting::put('chat_enabled', (bool) ($data['chat_enabled'] ?? false));

        Notification::make()->title('Saved. The web app shows the change now; the phone app at its next sync.')->success()->send();
    }
}
