@extends('layouts.app')
@section('title', 'Call Analytics')

@section('content')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Call Analytics
            <small>Insights and reports on AI calls</small>
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <!-- Stats Boxes -->
        <div class="row">
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="info-box">
                    <span class="info-box-icon bg-aqua"><i class="fa fa-clock-o"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Avg Duration</span>
                        <span class="info-box-number">{{ round($avg_duration, 2) }}s</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="info-box">
                    <span class="info-box-icon bg-green"><i class="fa fa-trophy"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Success Rate</span>
                        <span class="info-box-number">{{ $success_rate }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                @component('components.widget', ['class' => 'box-primary', 'title' => 'Call Outcomes'])
                    <div style="height: 300px;">
                        <canvas id="outcomesChart"></canvas>
                    </div>
                @endcomponent
            </div>
            <div class="col-md-6">
                @component('components.widget', ['class' => 'box-primary', 'title' => 'Call Volume (Daily)'])
                    <div style="height: 300px;">
                        <canvas id="volumeChart"></canvas>
                    </div>
                @endcomponent
            </div>
        </div>
    </section>
@endsection

@section('javascript')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.min.js"></script>
<script>
    $(document).ready(function() {
        // Outcomes Chart
        var outcomesData = @json($outcomes);
        var labels = [];
        var data = [];
        var colors = ['#f56954', '#00a65a', '#f39c12', '#00c0ef', '#3c8dbc', '#d2d6de'];

        $.each(outcomesData, function(index, item) {
            labels.push(item.outcome || 'Unknown');
            data.push(item.count);
        });

        var ctx = document.getElementById('outcomesChart').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors.slice(0, data.length)
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'right'
                }
            }
        });

        // Volume Chart
        var volumeData = @json($daily_calls);
        var volumeLabels = [];
        var volumeCounts = [];

        $.each(volumeData, function(index, item) {
            volumeLabels.push(item.date);
            volumeCounts.push(item.count);
        });

        var ctx2 = document.getElementById('volumeChart').getContext('2d');
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: volumeLabels,
                datasets: [{
                    label: 'Calls',
                    data: volumeCounts,
                    backgroundColor: '#3c8dbc'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    yAxes: [{
                        ticks: {
                            beginAtZero: true,
                            stepSize: 1
                        }
                    }]
                }
            }
        });
    });
</script>
@endsection
