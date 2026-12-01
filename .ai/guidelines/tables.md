# Tables

- Every `<flux:table>` starts with a header row: `<flux:table.columns>` with one
  `<flux:table.column>` per column, before `<flux:table.rows>`.
  `tests/Feature/TableStructureTest.php` fails otherwise.
- Translate the column labels, grouped under a `table.columns` key next to the
  page's other strings (e.g.
  `ui.workspaces.settings.members.table.columns.name`).
- Every column gets a visible label, including a column holding row actions
  ("Actions"). Keep every column left-aligned, the default.

```blade
<flux:table>
    <flux:table.columns>
        <flux:table.column>{{ __('ui.workspaces.settings.members.table.columns.name') }}</flux:table.column>
        <flux:table.column>{{ __('ui.workspaces.settings.members.table.columns.actions') }}</flux:table.column>
    </flux:table.columns>

    <flux:table.rows>
        {{-- ... --}}
    </flux:table.rows>
</flux:table>
```
