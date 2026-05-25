@extends('layouts.app')
@section('title', 'Live Calls')

@section('content')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Live Calls
            <small>Monitor ongoing AI calls</small>
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        @component('components.widget', ['class' => 'box-primary', 'title' => 'Active Calls'])
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Duration</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($live_calls as $log)
                            <tr>
                                <td>{{ $log->contact->name ?? 'N/A' }}</td>
                                <td><span class="label label-info">{{ $log->status }}</span></td>
                                <td>{{ $log->duration }}s</td>
                                <td>
                                    <button class="btn btn-xs btn-default disabled">No Action</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">No active calls</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endcomponent
    </section>
@endsection
