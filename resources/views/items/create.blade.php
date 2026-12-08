@extends('layouts.admin')

@section('title', 'Add item')
@section('eyebrow', 'Inventory')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-start">
        <div class="panel p-3 p-lg-4 flex-grow-1" style="max-width:760px;min-width:0">
            <form method="POST" action="{{ route('items.store') }}" enctype="multipart/form-data">
                @csrf
                @include('items._form', ['item' => $item])

                <div class="d-flex align-items-center gap-3 mt-4">
                    <button type="submit" class="btn btn-dark">Save item</button>
                    <a href="{{ route('items.index') }}" class="text-muted text-decoration-none small">Cancel</a>
                </div>
            </form>
        </div>

        <div class="panel p-3 p-lg-4" style="max-width:340px;min-width:280px">
            <div class="d-flex align-items-center gap-2 mb-2">
                <i class="bi bi-stars fs-5" style="color:#3730a3"></i>
                <h2 class="h6 fw-bold mb-0">Scan with AI</h2>
            </div>
            <p class="text-muted small">
                Photograph the item and the AI will suggest a name, category, unit and notes.
                You always check them before saving.
            </p>

            <input id="scan-file" type="file" accept="image/*" capture="environment" class="form-control form-control-sm">

            <img id="scan-preview" alt="Preview" class="mt-2 rounded border w-100 d-none" style="max-height:200px;object-fit:contain">

            <button id="scan-run" type="button" class="btn btn-dark btn-sm w-100 mt-2" disabled>
                <span class="scan-idle">Analyse photo</span>
                <span class="scan-busy d-none">
                    <span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Analysing…
                </span>
            </button>

            <div id="scan-status" class="small mt-2" role="status" aria-live="polite"></div>

            <hr>
            <p class="text-muted mb-0" style="font-size:.72rem">
                The photo is sent to an AI service to read item details. Don't include people or private information.
            </p>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.querySelector('form[action="{{ route('items.store') }}"]');
    const fileInput = document.getElementById('scan-file');
    const preview = document.getElementById('scan-preview');
    const runButton = document.getElementById('scan-run');
    const status = document.getElementById('scan-status');
    const idle = runButton.querySelector('.scan-idle');
    const busy = runButton.querySelector('.scan-busy');
    const csrf = form.querySelector('input[name="_token"]').value;

    let chosenFile = null;

    fileInput.addEventListener('change', () => {
        chosenFile = fileInput.files[0] || null;
        runButton.disabled = !chosenFile;

        if (chosenFile) {
            preview.src = URL.createObjectURL(chosenFile);
            preview.classList.remove('d-none');
        } else {
            preview.classList.add('d-none');
        }
    });

    runButton.addEventListener('click', async () => {
        if (!chosenFile) return;

        runButton.disabled = true;
        idle.classList.add('d-none');
        busy.classList.remove('d-none');
        status.innerHTML = '';

        const body = new FormData();
        body.append('image', chosenFile);

        try {
            const response = await fetch('{{ route('items.classify') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body,
            });
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Could not read the photo.');
            }

            applyResult(data);

            // Put the same photo on the form so Save stores it with the item
            const transfer = new DataTransfer();
            transfer.items.add(chosenFile);
            document.getElementById('image').files = transfer.files;
        } catch (error) {
            status.innerHTML = '<span class="text-danger">' + error.message + '</span>';
        } finally {
            idle.classList.remove('d-none');
            busy.classList.add('d-none');
            runButton.disabled = false;
        }
    });

    function applyResult(data) {
        let filled = [];

        const setField = (key, value) => {
            const field = document.querySelector('[data-ai-field="' + key + '"]');
            if (!value || !field) return;
            field.value = value;
            field.style.backgroundColor = '#fef9c3';
            filled.push(field);
        };

        setField('name', data.name);
        setField('unit', data.unit);
        setField('expiry_date', data.expiry_date);

        // Category comes back as a name; find its option
        if (data.category) {
            const select = document.querySelector('[data-ai-field="category_id"]');
            const option = [...select.options].find(o => o.text.trim() === data.category);
            if (option) setField('category_id', option.value);
        }

        const hint = document.querySelector('[data-ai-category-hint]');
        if (data.suggested_new_category) {
            hint.textContent = 'Suggested new category: ' + data.suggested_new_category;
            hint.classList.remove('d-none');
        }

        // Notes: brand plus description
        const notes = [data.brand, data.description].filter(Boolean).join(' — ');
        if (notes) {
            const notesField = document.getElementById('notes');
            if (!notesField.value.trim()) {
                notesField.value = notes;
                notesField.style.backgroundColor = '#fef9c3';
                filled.push(notesField);
            }
        }

        filled.forEach(field => setTimeout(() => { field.style.backgroundColor = ''; }, 4000));

        const confidence = Math.round((data.confidence || 0) * 100);
        status.innerHTML = '<span class="text-success"><i class="bi bi-check-circle me-1"></i>'
            + 'AI confidence ' + confidence + '% — please check.</span>';
    }
})();
</script>
@endpush
