@props(['errors'=>[]])@if($errors)<ul class="list-disc pl-5 text-sm text-red-700">@foreach($errors as $error)<li>{{$error}}</li>@endforeach</ul>@endif
