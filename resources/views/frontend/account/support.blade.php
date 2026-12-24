@extends('layouts.account')

@section('title', 'Support')
@section('account_tab', 'support')

@section('header_actions')
    <x-shop.filter-pills :filters="['all' => 'All', 'open' => 'Open', 'resolved' => 'Resolved']" />
@endsection

@section('account_content')
    @include('frontend.account._tickets', ['type' => 'support'])
@endsection
