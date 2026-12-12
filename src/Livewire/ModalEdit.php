<?php

namespace Ades4827\Sprintflow\Livewire;

use Illuminate\Support\Str;
use LivewireUI\Modal\ModalComponent;

/**
 * Generic modal (wire-elements/modal) that renders the Livewire form of a model with is_modal = true.
 *
 * Registered as "sf.modal-edit" when wire-elements/modal is installed. Open it from a component:
 *
 * $this->dispatch('openModal', 'sf.modal-edit', [
 *     'modal_title' => 'Modifica amministratore',
 *     'model' => Admin::classSlug(),          // loads the component "{component_folder}.admin-form"
 *     'component_folder' => 'admin.forms',
 *     'load_entity' => true,                  // pass the model as $admin instead of model_id
 *     'model_class' => Admin::class,
 *     'model_id' => $id,                      // null to create
 * ]);
 *
 * The form closes the modal with feedbackAndClose($message, true) and tables refresh on "modelSaved".
 */
class ModalEdit extends ModalComponent
{
    public string $modal_title;

    /**
     * True to pass the loaded model to the form (as ${model}), false to pass model_id.
     */
    public bool $load_entity = false;

    /**
     * Model slug, used to guess the form component name: "{model}-form".
     */
    public string $model;

    /**
     * Fully qualified model class, required with load_entity.
     */
    public ?string $model_class = null;

    /**
     * Id of the model to edit, null to create.
     */
    public ?int $model_id = null;

    /**
     * Livewire component to render; guessed from $model and $component_folder when empty.
     */
    public ?string $livewire_component = null;

    /**
     * Folder (dot notation) of the guessed form component, e.g. "admin.forms".
     */
    public ?string $component_folder = null;

    /**
     * Extra data passed to the form as $additional_data.
     */
    public array $additional_data = [];

    public array $component_params = [];

    public function mount(): void
    {
        if (! $this->livewire_component) {
            $this->livewire_component = Str::kebab(str_replace('_', '-', $this->model).'-form');
            if ($this->component_folder) {
                $this->livewire_component = $this->component_folder.'.'.$this->livewire_component;
            }
        }

        if ($this->load_entity) {
            $this->component_params = [
                $this->model => $this->model_class::find($this->model_id),
                'additional_data' => $this->additional_data,
                'is_modal' => true,
            ];
        } else {
            $this->component_params = [
                'model_id' => $this->model_id,
                'additional_data' => $this->additional_data,
                'is_modal' => true,
            ];
        }
    }

    public function render()
    {
        return view('sprintflow::livewire.modal-edit');
    }
}
