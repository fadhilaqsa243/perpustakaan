@extends('layouts.app', ['mode' => 'secure'])

@section('title', 'Discover — BookBase')

@section('content')
    @include('partials.discover')
@endsection

@section('aside')
    @include('partials.discover-aside')
@endsection
