@extends('layouts.app', ['mode' => 'vuln'])

@section('title', 'Discover — BookBase')

@section('content')
    @include('partials.discover')
@endsection

@section('aside')
    @include('partials.discover-aside')
@endsection
