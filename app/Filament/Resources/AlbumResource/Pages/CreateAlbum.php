<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlbumResource\Pages;

use App\Filament\Concerns\HasCenteredStickyFormActions;
use App\Filament\Resources\AlbumResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CreateAlbum extends CreateRecord
{
    use HasCenteredStickyFormActions;

    protected static string $resource = AlbumResource::class;

    /**
     * Seitentitel des Formulars.
     */
    public function getTitle(): string
    {
        return 'Neues Fotoalbum';
    }

    /**
     * Kurze Erklärung unter dem Seitentitel.
     */
    public function getSubheading(): ?string
    {
        return 'Erstellen Sie ein Fotoalbum für eine Schul- oder Klassenaktivität inklusive DSGVO-Freigabe.';
    }

    /**
     * Schützt die Albumerstellung (z. B. bei großem 120-Foto-Upload) vor Doppel-Übermittlungen
     * durch eine atomare Sperre pro Benutzer und Slug sowie sauberes Abfangen von Duplikat-Fehlern.
     */
    #[Exposed]
    public function create(bool $another = false): void
    {
        if ($this->isCreating) {
            return;
        }

        $slugCandidate = Str::slug((string) ($this->data['slug'] ?? $this->data['title'] ?? ''));

        if ($slugCandidate === '') {
            parent::create($another);

            return;
        }

        $lockKey = sprintf('album-create:%s:%s', (string) (auth()->id() ?? 'guest'), $slugCandidate);
        $lock = Cache::lock($lockKey, 60);

        if (! $lock->get()) {
            Notification::make()
                ->warning()
                ->title('Fotoalbum wird bereits gespeichert')
                ->body('Bitte warten Sie einen Moment, bis der laufende Speichervorgang abgeschlossen ist.')
                ->send();

            return;
        }

        try {
            parent::create($another);
        } catch (UniqueConstraintViolationException) {
            $this->addError('data.slug', 'Ein Fotoalbum mit dieser Kurz-URL (Slug) existiert bereits.');

            Notification::make()
                ->warning()
                ->title('Fotoalbum existiert bereits')
                ->body('Ein Fotoalbum mit dieser Kurz-URL wurde bereits gespeichert. Es wurde kein Duplikat angelegt.')
                ->send();
        } finally {
            $lock->release();
        }
    }

    /**
     * Ergänzt die Speichern-Schaltfläche um einen eindeutigen Lade-/Deaktivierungszustand
     * während langsamer Mehrfach-Foto-Uploads.
     */
    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->livewireTarget('create,createAnother')
            ->extraAttributes([
                'wire:loading.attr' => 'disabled',
            ]);
    }

    /**
     * Deaktiviert auch „Erstellen & weiteres anlegen“ während des laufenden Speichervorgangs.
     */
    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()
            ->livewireTarget('create,createAnother')
            ->extraAttributes([
                'wire:loading.attr' => 'disabled',
            ]);
    }

    /**
     * Setzt den aktuell angemeldeten Benutzer automatisch als Ersteller des Fotoalbums.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->id();

        return $data;
    }
}
