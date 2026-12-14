{{-- El botón "Recibir" completa la acción y el título (ver inventory.js). --}}
<dialog id="dlg-return">
    <div class="dlg-head"><h2>Recibir devolución</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <p class="dlg-sub" data-dialog-title>Herramienta</p>
        <form method="post" action="#">
            @csrf
            <label class="f">Inspección: estado al devolver
                <select name="return_condition" required>
                    @foreach(\App\Models\Tool::CONDITIONS as $c)<option>{{ $c }}</option>@endforeach
                </select>
            </label>
            <p class="hint">Si no vuelve en buen estado, la herramienta pasa a mantenimiento.</p>
            <label class="f">Observaciones<textarea name="return_notes" placeholder="Opcional: piezas faltantes, golpes, limpieza…"></textarea></label>
            <button class="btn block">Registrar devolución</button>
        </form>
    </div>
</dialog>
