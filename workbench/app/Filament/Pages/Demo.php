<?php

namespace Workbench\App\Filament\Pages;

use CodeWithKyrian\FilamentDateRange\Forms\Components\DateRangePicker;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

/**
 * Every kind of field with the value that applies as its placeholder. Empty a field to see
 * it again, and press the right arrow key in an empty field to take it over.
 *
 * @property-read Schema $form
 */
class Demo extends Page
{
    protected static ?string $slug = 'demo';

    protected static ?string $title = 'Fallback placeholders';

    private const CARRIERS = ['dhl' => 'DHL', 'ups' => 'UPS'];

    private const DAY = 'd.m.Y';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['company' => 'Blautal Bau GmbH', 'default_carrier' => 'dhl', 'invoiced_on' => '2027-01-15']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('A value inherited from another field')
                    ->description('The recipient is the company, unless it is named here. The company reports a change when it is left. Empty it to see the examples: nothing applies then, and the right arrow key leaves both alone.')
                    ->schema([
                        TextInput::make('company')
                            ->placeholder('e.g. Blautal Bau GmbH')
                            ->live(onBlur: true),
                        TextInput::make('invoice_recipient')
                            ->fallbackPlaceholder(fn (Get $get): ?string => $get('company'), example: 'e.g. Accounts payable'),
                    ]),
                Section::make('Defaults')
                    ->schema([
                        TextInput::make('email')
                            ->email()
                            ->fallbackPlaceholder('billing@example.test'),
                        TextInput::make('payment_terms')
                            ->numeric()
                            ->suffix('days')
                            ->fallbackPlaceholder('14'),
                        Textarea::make('address')
                            ->fallbackPlaceholder("1 Example Street\nSpringfield"),
                        ColorPicker::make('color')
                            ->fallbackPlaceholder('#112233'),
                        Select::make('language')
                            ->options(['de' => 'German', 'en' => 'English'])
                            ->native(false)
                            ->fallbackPlaceholder('German'),
                        Select::make('default_carrier')
                            ->options(self::CARRIERS)
                            ->live(),
                    ]),
                Section::make('A select that follows another field')
                    ->description('Filament hands a select its placeholder once. The key sets the section up anew when the default carrier changes.')
                    ->key(fn (Get $get): string => 'shipping-'.$get('default_carrier'), isInheritable: false)
                    ->schema([
                        Select::make('carrier')
                            ->options(self::CARRIERS)
                            ->native(false)
                            ->fallbackPlaceholder(fn (Get $get): ?string => self::CARRIERS[$get('default_carrier')] ?? null),
                    ]),
                Section::make('A day that follows another field')
                    ->description('A field with a placeholder of its own kind: the date picker of filament-date-range, with the macro the panel provider registers for it. The delivery date is the invoice date, unless a day is picked or typed here.')
                    ->schema([
                        DateRangePicker::make('invoiced_on')
                            ->singleDate()
                            ->displayFormat(self::DAY)
                            ->live(),
                        DateRangePicker::make('delivered_on')
                            ->singleDate()
                            ->editableInputs()
                            ->displayFormat(self::DAY)
                            ->fallbackPlaceholder(fn (Get $get): ?string => filled($get('invoiced_on')) ? Carbon::parse($get('invoiced_on'))->format(self::DAY) : null),
                    ]),
                Section::make('An example')
                    ->description('A plain placeholder(): the right arrow key leaves it alone.')
                    ->schema([
                        TextInput::make('vat_id')
                            ->placeholder('e.g. DE123456789'),
                    ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedSchema::make('form')]);
    }
}
