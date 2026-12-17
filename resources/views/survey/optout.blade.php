@extends('survey.layout')
@section('content')
    @if($done)
        <div class="card pad" role="status">{{ __('Sie erhalten keine weiteren Umfragen mehr von uns.') }}</div>
    @else
        <form method="post" action="{{ route('survey.optout.store', $token) }}" class="card pad">
            @csrf
            <p class="mb-4">{{ __('Möchten Sie keine Einladungen zu Umfragen mehr erhalten?') }}</p>
            <button class="btn btn-primary">{{ __('Abmelden bestätigen') }}</button>
        </form>
    @endif
@endsection
