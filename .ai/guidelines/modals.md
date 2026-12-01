# Modals

- Build every modal with the `<x-modal>` Blade component
  (`resources/views/components/modal.blade.php`), never with `<flux:modal>`
  directly. `tests/Feature/ModalStructureTest.php` fails otherwise.
- The component gives every modal the same structure, as in the Flux
  documentation: a heading (the close button sits next to it), an optional
  description, optional content, then the actions on the right after a "Cancel"
  button.
- Pass `name`, `heading` and, when useful, `description`. Put the action buttons
  in the `actions` slot; "Cancel" is added for you.
- For a form, pass `submit` with the Livewire action (e.g. `submit="create"`)
  and use `type="submit"` on the button in the `actions` slot.

```blade
<x-modal
    name="delete-workspace"
    :heading="__('ui.workspaces.settings.danger.delete_confirm.heading', ['name' => $workspace->displayName()])"
    :description="__('ui.workspaces.settings.danger.delete_confirm.text')"
>
    <x-slot:actions>
        <flux:button variant="danger" wire:click="delete">{{ __('ui.workspaces.settings.danger.delete') }}</flux:button>
    </x-slot:actions>
</x-modal>
```
