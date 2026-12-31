@extends('layouts.app')

@section('title', 'ကြေညာချက်များ · Football Planner')
@section('page-title', 'ကြေညာချက်များ')
@section('page-title-my', 'ကြေညာချက်များ')
@section('page-title-en', 'Fan Announcements')

@section('content')
    @include('fans.partials.announcements', [
        'fanNews' => $fanNews ?? [],
        'adminAnnouncements' => $adminAnnouncements ?? [],
    ])
@endsection
