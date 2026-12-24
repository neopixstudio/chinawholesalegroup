@extends('layouts.account')

@section('title', 'Complains')
@section('account_tab', 'complain')

@section('header_actions')
    <x-shop.filter-pills :filters="['all' => 'All', 'open' => 'Open', 'resolved' => 'Resolved']" />
@endsection

@section('account_content')
    @include('frontend.account._tickets', ['type' => 'complaint'])
@endsection
