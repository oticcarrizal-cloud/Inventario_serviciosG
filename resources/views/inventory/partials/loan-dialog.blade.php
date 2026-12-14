{{-- Variables: $tools (colección), $departments (arreglo), $fixed (Tool|null) --}}
<dialog id="dlg-loan" @if(old('_form') === 'loan' || request('nuevo')) data-autoopen @endif>
    <div class="dlg-head"><h2>Registrar préstamo</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <form method="post" action="{{ route('inventory.loans.store') }}">
            @csrf
            <input type="hidden" name="_form" value="loan">
            @if(!empty($fixed))
                <input type="hidden" name="tool_id" value="{{ $fixed->id }}">
                <p class="dlg-sub">{{ $fixed->code }} · {{ $fixed->name }} ({{ $fixed->quantity }} disponible/s)</p>
            @else
                <label class="f">Activo
                    <select name="tool_id" required>
                        <option value="">Selecciona una activo disponible</option>
                        @foreach($tools as $t)
                            <option value="{{ $t->id }}" @selected(old('tool_id') == $t->id)>{{ $t->code }} · {{ $t->name }} ({{ $t->quantity }})</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="f">Empleado o cuadrilla responsable<input name="borrower_name" value="{{ old('borrower_name') }}" required></label>
            <div class="row2">
                <label class="f">Cédula<input name="borrower_id_number" value="{{ old('borrower_id_number') }}" required></label>
                <label class="f">Cantidad<input type="number" min="1" name="quantity" value="{{ old('quantity', 1) }}" required></label>
            </div>
            <label class="f">Departamento / unidad de trabajo
                <input name="department" maxlength="160" value="{{ old('department') }}" placeholder="Escribe el departamento o cuadrilla" required>
            </label>
            <button class="btn block">Registrar préstamo</button>
        </form>
    </div>
</dialog>
