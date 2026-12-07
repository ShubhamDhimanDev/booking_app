@php
    $content = $section->content ?? [];
    $updateUrl = $updateUrl ?? route('admin.sections.update', $section);
    $destroyUrl = $destroyUrl ?? route('admin.sections.destroy', $section);
@endphp
<div class="section-card border rounded mb-3" data-id="{{ $section->id }}" id="section-{{ $section->id }}">
    <div class="d-flex align-items-center gap-2 p-2 border-bottom bg-transparent">
        <span class="drag-handle mdi mdi-drag" style="cursor: grab; font-size: 1.5rem;" title="Drag to reorder"></span>
        <i class="mdi {{ $def['icon'] ?? 'mdi-view-dashboard' }}"></i>
        <strong>{{ $def['label'] ?? $section->type }}</strong>
        <span class="badge bg-secondary hidden-badge {{ $section->is_visible ? 'd-none' : '' }}">Hidden</span>
        @if(! empty($content['heading'])) <span class="text-muted text-truncate" style="max-width: 320px;">{{ $content['heading'] }}</span> @endif
        <button class="btn btn-sm btn-outline-secondary ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#section-body-{{ $section->id }}">Edit</button>
        <button class="btn btn-sm btn-outline-danger" form="delete-section-{{ $section->id }}" onclick="return confirm('Delete this section?')">Delete</button>
    </div>
    <div class="collapse {{ session('open_section') == $section->id ? 'show' : '' }}" id="section-body-{{ $section->id }}">
        <form action="{{ $updateUrl }}" method="POST" class="p-3" @if($ajax ?? false) data-ajax @endif>
            @csrf @method('PUT')
            @foreach($def['fields'] ?? [] as $name => $field)
                @include('admin.cms.sections._field', [
                    'inputName' => "content[$name]",
                    'field' => $field,
                    'value' => $content[$name] ?? null,
                    'uid' => $section->id . '-' . $name,
                ])
            @endforeach
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" name="is_visible" value="1" id="vis-{{ $section->id }}" {{ $section->is_visible ? 'checked' : '' }}>
                <label class="form-check-label" for="vis-{{ $section->id }}">Visible on the public page</label>
            </div>
            <button class="btn btn-primary btn-sm">Save section</button>
            <span class="save-status small ms-2" role="status"></span>
        </form>
        <form id="delete-section-{{ $section->id }}" action="{{ $destroyUrl }}" method="POST" class="d-none">
            @csrf @method('DELETE')
        </form>
    </div>
</div>
