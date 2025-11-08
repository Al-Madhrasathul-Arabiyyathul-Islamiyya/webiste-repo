<?php

namespace App\Filament\Admin\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class EditProfile extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationLabel = 'My Profile';
    protected static ?string $title = 'Edit Profile';
    protected static ?int $navigationSort = 99;

    public ?array $data = [];

    public function mount(): void
    {
        $user = Auth::user();
        
        // Convert multilingual fields back to form format
        $nameData = is_string($user->name) ? json_decode($user->name, true) : $user->name;
        $designationData = is_string($user->designation) ? json_decode($user->designation, true) : $user->designation;
        
        $this->form->fill([
            'name_en' => $nameData['en'] ?? '',
            'name_dv' => $nameData['dv'] ?? '',
            'name_ar' => $nameData['ar'] ?? '',
            'designation_en' => $designationData['en'] ?? '',
            'designation_dv' => $designationData['dv'] ?? '',
            'designation_ar' => $designationData['ar'] ?? '',
            'phone' => $user->phone,
            'email' => $user->email,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Personal Information')
                    ->description('Update your personal details and contact information.')
                    ->schema([
                        TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->disabled()
                            ->helperText('Email cannot be changed. Contact your administrator if needed.'),
                        
                        TextInput::make('phone')
                            ->label('Phone Number')
                            ->tel()
                            ->maxLength(255),
                    ]),

                Section::make('Multilingual Name')
                    ->description('Your name in different languages.')
                    ->schema([
                        TextInput::make('name_en')
                            ->label('Name (English)')
                            ->required()
                            ->maxLength(255),
                        
                        TextInput::make('name_dv')
                            ->label('Name (Dhivehi)')
                            ->maxLength(255),
                        
                        TextInput::make('name_ar')
                            ->label('Name (Arabic)')
                            ->maxLength(255),
                    ]),

                Section::make('Multilingual Designation')
                    ->description('Your job title or designation in different languages.')
                    ->schema([
                        TextInput::make('designation_en')
                            ->label('Designation (English)')
                            ->maxLength(255),
                        
                        TextInput::make('designation_dv')
                            ->label('Designation (Dhivehi)')
                            ->maxLength(255),
                        
                        TextInput::make('designation_ar')
                            ->label('Designation (Arabic)')
                            ->maxLength(255),
                    ]),

                Section::make('Profile Avatar')
                    ->description('Upload a profile picture. This will replace any existing avatar.')
                    ->schema([
                        FileUpload::make('avatar')
                            ->label('Profile Picture')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                '1:1',
                            ])
                            ->maxSize(5120) // 5MB
                            ->directory('avatars')
                            ->visibility('public')
                            ->helperText('Upload a square image for best results. Maximum file size: 5MB.')
                            ->nullable(),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save Changes')
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $user = Auth::user();

        // Prepare multilingual data
        $nameData = [
            'en' => $data['name_en'],
            'dv' => $data['name_dv'] ?: $data['name_en'],
            'ar' => $data['name_ar'] ?: $data['name_en'],
        ];

        $designationData = [
            'en' => $data['designation_en'],
            'dv' => $data['designation_dv'] ?: $data['designation_en'],
            'ar' => $data['designation_ar'] ?: $data['designation_en'],
        ];

        // Update user data
        $updateData = [
            'name' => json_encode($nameData),
            'designation' => json_encode($designationData),
            'phone' => $data['phone'],
        ];

        // Handle avatar upload using media system
        if (isset($data['avatar']) && $data['avatar']) {
            // Get the uploaded file path from Filament
            $avatarPath = Storage::disk('public')->path($data['avatar']);
            
            if (file_exists($avatarPath)) {
                // Remove existing avatar media
                $user->clearMediaCollection('avatar');
                
                // Create new media record
                $fileName = basename($data['avatar']);
                $media = \App\Models\Media::create([
                    'name' => 'Profile Avatar',
                    'file_name' => $fileName,
                    'mime_type' => mime_content_type($avatarPath),
                    'disk' => 'public',
                    'size' => filesize($avatarPath),
                    'collection_name' => 'avatar',
                    'manipulations' => [],
                    'custom_properties' => [
                        'source' => 'profile_upload',
                    ],
                    'generated_conversions' => [],
                    'responsive_images' => [],
                    'order_column' => 1,
                ]);
                
                // Move file to media directory
                $newPath = 'media/' . $fileName;
                Storage::disk('public')->move($data['avatar'], $newPath);
                
                // Associate media with user
                $user->addMedia($media->id, 'avatar', 0);
                
                // Clear the avatar field since we're using media system
                $updateData['avatar'] = null;
            }
        }

        $user->update($updateData);

        Notification::make()
            ->title('Profile Updated')
            ->body('Your profile has been successfully updated.')
            ->success()
            ->send();

        // Refresh the form with updated data
        $this->mount();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return Auth::check();
    }
}