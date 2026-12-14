@extends('inventory.layout')
@section('title', $tool->exists ? 'Editar activo' : 'Nuevo activo')
@section('heading', $tool->exists ? 'Editar activo' : 'Nuevo activo')
@section('back', $tool->exists ? route('inventory.tools.show', $tool) : route('inventory.tools.index'))
@section('content')
<div class="head"><div><h1>{{ $tool->exists ? 'Editar activo' : 'Nuevo activo' }}</h1><p>Registra las características y presentación del activo.</p></div></div>
<form class="card" id="tool-form" method="post" enctype="multipart/form-data" action="{{ $tool->exists ? route('inventory.tools.update', $tool) : route('inventory.tools.store') }}">
    @csrf
    @if($tool->exists)@method('PUT')@endif
    <div class="row2">
        <label class="f">Tipo de inventario
            <select name="asset_type" id="asset_type" required>
                <option value="herramienta" @selected(old('asset_type',$tool->asset_type ?? 'herramienta') === 'herramienta')>Herramientas</option>
                <option value="material" @selected(old('asset_type',$tool->asset_type ?? '') === 'material')>Materiales de Cuadrilla</option>
            </select>
        </label>
        <label class="f">Artículo / material
            <input type="text" name="name" value="{{ old('name', $tool->name) }}" placeholder="Escribe el nombre del artículo o material" maxlength="180" required>
        </label>
        <label class="f">Código de activo<input name="code" value="{{ old('code', $tool->code) }}" required></label>
        <label class="f">Presentación / unidad
            <input type="text" name="unit" value="{{ old('unit', $tool->unit) }}" placeholder="Ej. unidad, saco, litro" maxlength="60" required>
        </label>
        <label class="f">Almacén / ubicación
            <select name="warehouse_id"><option value="">Sin almacén</option>@foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id', $tool->warehouse_id) == $w->id)>{{ $w->name }}</option>@endforeach</select>
        </label>
        <label class="f">Estado
            <select name="status">@foreach($statuses as $s)<option @selected(old('status', $tool->status) === $s)>{{ $s }}</option>@endforeach</select>
        </label>
        <label class="f">Condición física
            <select name="condition">@foreach(\App\Models\Tool::CONDITIONS as $s)<option @selected(old('condition', $tool->condition) === $s)>{{ $s }}</option>@endforeach</select>
        </label>
        <label class="f">Cantidad en almacén<input type="number" min="0" name="quantity" value="{{ old('quantity', $tool->quantity ?? 1) }}" required></label>
        <label class="f">Stock mínimo<input type="number" min="0" name="minimum_stock" value="{{ old('minimum_stock', $tool->minimum_stock ?? 0) }}"></label>
        <label class="f">Fecha de adquisición<input type="date" name="acquisition_date" value="{{ old('acquisition_date', $tool->acquisition_date?->format('Y-m-d')) }}"></label>
    </div>
    <div class="row2">
        <label class="f f-upload">Fotografía del activo <small>Se optimizará automáticamente al guardar. Puedes seleccionar cualquier formato de imagen compatible con tu navegador.</small>
            <span class="file-picker"><span class="file-picker-icon">↑</span><span class="file-picker-copy"><strong id="photo_file_name">Seleccionar archivo</strong><small>Haz clic para buscar una imagen</small></span><span class="file-picker-action">Examinar</span><input type="file" name="photo" id="photo" accept="image/*"></span>
            <small id="photo_error" role="alert" hidden></small>
            @if($tool->photo_path)<small>Ya existe una fotografía. Si cargas otra, se reemplazará.</small>@endif
        </label>
    </div>
    <label class="f">Descripción<textarea name="description">{{ old('description', $tool->description) }}</textarea></label>
    <div class="btn-row"><button class="btn">Guardar activo</button><a class="btn ghost" href="{{ $tool->exists ? route('inventory.tools.show', $tool) : route('inventory.tools.index') }}">Cancelar</a></div>
</form>
<script nonce="{{ request()->attributes->get('cspNonce') }}">
(() => {
 const photo = document.getElementById('photo'), photoName = document.getElementById('photo_file_name');
 const photoError = document.getElementById('photo_error');
 const form = document.getElementById('tool-form');
 let optimizingPhoto = false;
 photo.addEventListener('change',()=>{
  photo.dataset.optimized = '';
  photoError.hidden = true;
  photoName.textContent = photo.files.length ? photo.files[0].name : 'Seleccionar archivo';
 });
 form.addEventListener('submit', async (event) => {
  if (photo.files.length && photo.dataset.optimized !== 'true') {
   event.preventDefault();
   if (optimizingPhoto) return;
   optimizingPhoto = true;
   photoError.hidden = true;
   try {
    const original = photo.files[0];
    const image = typeof createImageBitmap === 'function'
     ? await createImageBitmap(original)
     : await loadImage(original);
    const scale = Math.min(1, 1400 / Math.max(image.width, image.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(image.width * scale));
    canvas.height = Math.max(1, Math.round(image.height * scale));
    const context = canvas.getContext('2d');
    if (!context) throw new Error('El navegador no pudo preparar la imagen.');
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    if (typeof image.close === 'function') image.close();
    const compressed = await new Promise((resolve, reject) => {
     canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('El navegador no pudo comprimir la imagen.')), 'image/webp', 0.78);
    });
    if (compressed.type !== 'image/webp') throw new Error('El navegador no admite la compresión WebP.');
    const transfer = new DataTransfer();
    transfer.items.add(new File([compressed], 'fotografia.webp', { type: 'image/webp' }));
    photo.files = transfer.files;
    photo.dataset.optimized = 'true';
    photoName.textContent = `${original.name} (${(original.size / 1048576).toFixed(2)} MB → ${(compressed.size / 1048576).toFixed(2)} MB)`;
    form.requestSubmit(event.submitter || undefined);
   } catch (error) {
    photoError.textContent = error instanceof Error ? error.message : 'No se pudo procesar la imagen. Prueba con otro archivo.';
    photoError.hidden = false;
   } finally {
    optimizingPhoto = false;
   }
  }
 });
 function loadImage(file) {
  return new Promise((resolve, reject) => {
   const url = URL.createObjectURL(file), image = new Image();
   image.onload = () => { URL.revokeObjectURL(url); resolve(image); };
   image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('El navegador no puede abrir este formato de imagen.')); };
   image.src = url;
  });
 }
})();
</script>
@endsection
