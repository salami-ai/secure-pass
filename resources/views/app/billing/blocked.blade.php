@extends('layouts.admin')

@section('title', 'Subscription paused — Secure Pass')
@section('heading', 'Subscription paused')

@section('content')
    <section class="glass-card p-5">
        <h2 class="section-heading">{{ $estate->name }} is offline for billing</h2>
        <p class="mt-3 text-sm text-slate-300">
            This estate’s trial has ended or the subscription is inactive. Ask your estate admin to complete payment on the Billing page.
        </p>
        <form method="POST" action="{{ route('logout') }}" class="mt-5">
            @csrf
            <button type="submit" class="btn-secondary">Log out</button>
        </form>
    </section>
@endsection
