<?php

namespace App\Filament\Resources\MaterialTransactionResource\Pages;

use App\Actions\Inventory\RecordMaterialTransaction;
use App\Filament\Resources\MaterialTransactionResource;
use App\Support\FilamentRoleAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateMaterialTransaction extends CreateRecord
{
    protected static string $resource = MaterialTransactionResource::class;

    /**
     * Fields kept after "Save & add another" so store keepers can enter the next line item.
     *
     * @var array<string, mixed>
     */
    protected array $createAnotherPreserved = [];

    protected function handleRecordCreation(array $data): Model
    {
        $user = FilamentRoleAccess::user();
        $status = FilamentRoleAccess::defaultTransactionStatus();

        try {
            return app(RecordMaterialTransaction::class)->execute([
                'site_id' => (int) $data['site_id'],
                'material_id' => (int) $data['material_id'],
                'direction' => $data['direction'],
                'quantity' => $data['quantity'],
                'm2_coverage' => $data['m2_coverage'] ?? null,
                'maintenance_status' => $data['maintenance_status'] ?? null,
                'production_stage' => $data['production_stage'] ?? null,
                'from_site_id' => $data['from_site_id'] ?? null,
                'to_site_id' => $data['to_site_id'] ?? null,
                'ref_no' => $data['ref_no'] ?? null,
                'supplier_name' => $data['supplier_name'] ?? null,
                'supplier_contact' => $data['supplier_contact'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'notes' => $data['notes'] ?? null,
                'status' => $status,
                'created_by' => $user?->id,
                'approved_by' => $status === 'approved' ? $user?->id : null,
            ]);
        } catch (ValidationException $e) {
            $mappedErrors = [];

            foreach ($e->errors() as $field => $messages) {
                $key = str_starts_with($field, 'data.') ? $field : 'data.'.$field;
                $mappedErrors[$key] = $messages;
            }

            $firstMessage = collect($mappedErrors)->flatten()->first();
            if (is_string($firstMessage) && $firstMessage !== '') {
                Notification::make()
                    ->danger()
                    ->title('Cannot record transaction')
                    ->body($firstMessage)
                    ->send();
            }

            throw ValidationException::withMessages($mappedErrors);
        }
    }

    public function createAnother(): void
    {
        $this->createAnotherPreserved = collect($this->data ?? [])
            ->only([
                'direction',
                'site_id',
                'to_site_id',
                'from_site_id',
                'transaction_date',
                'ref_no',
                'supplier_name',
                'supplier_contact',
                'maintenance_status',
                'production_stage',
            ])
            ->all();

        parent::createAnother();
    }

    protected function fillForm(): void
    {
        if ($this->createAnotherPreserved !== []) {
            $this->callHook('beforeFill');
            $this->form->fill($this->createAnotherPreserved);
            $this->createAnotherPreserved = [];
            $this->callHook('afterFill');

            return;
        }

        $prefill = [];
        $user = FilamentRoleAccess::user();
        $allowedDirections = FilamentRoleAccess::allowedTransactionDirections();

        $requestedDirection = request()->query('direction');
        if (is_string($requestedDirection) && in_array($requestedDirection, $allowedDirections, true)) {
            $prefill['direction'] = $requestedDirection;
        }

        $requestedSiteId = request()->query('site_id');
        if (is_numeric($requestedSiteId) && ! ($user?->isSiteEngineer() ?? false)) {
            $prefill['site_id'] = (int) $requestedSiteId;
        }

        if ($prefill === []) {
            parent::fillForm();

            return;
        }

        $this->callHook('beforeFill');
        $this->form->fill($prefill);
        $this->callHook('afterFill');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Save transaction');
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()
            ->label('Save & add another');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Material transaction recorded successfully.';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
