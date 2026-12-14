@extends('inventory.layout')
@section('title', ucfirst($page))
@section('content')
<div class="head"><div><h1>{{ ['privacidad'=>'Política de privacidad','terminos'=>'Términos y condiciones','cookies'=>'Política de cookies'][$page] }}</h1><p>Documento institucional del Sistema de Inventario de la Alcaldía de Carrizal.</p></div></div>
<div class="card">
@if($page==='privacidad')
<h2>Tratamiento de datos personales</h2><p>El sistema recopila únicamente los datos necesarios para gestionar usuarios, personal, préstamos, inventario, atenciones y auditoría. El acceso se limita según el rol asignado.</p><p>Los datos deben utilizarse exclusivamente para fines institucionales. Las credenciales y datos de autenticación no deben compartirse.</p><p>Las solicitudes de corrección o consulta deben canalizarse mediante el administrador del sistema.</p>
@elseif($page==='terminos')
<h2>Uso institucional</h2><p>El acceso está destinado al personal autorizado de la Alcaldía de Carrizal. Cada usuario es responsable de las operaciones realizadas con su cuenta.</p><p>Queda prohibido compartir credenciales, intentar acceder a módulos no autorizados o alterar registros sin autorización.</p><p>Las operaciones relevantes pueden quedar registradas en bitácoras de auditoría.</p>
@else
<h2>Uso de cookies</h2><p>El sistema utiliza cookies técnicas necesarias para mantener la sesión autenticada, proteger formularios y recordar preferencias esenciales.</p><p>No se utilizan cookies publicitarias en esta aplicación. Si se incorporan servicios externos, esta política deberá actualizarse antes de su activación.</p>
@endif
<p class="hint">Estos textos son una base operativa y deben ser revisados y aprobados por la asesoría jurídica y el responsable de protección de datos de la institución antes de producción.</p>
</div>
@endsection
