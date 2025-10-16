@extends('layouts.app')

@section('title','لوحة التحكم')

@section('content')
<div class="container">
  <h3 class="mb-4">لوحة التحكم - {{ now()->format('Y-m-d') }}</h3>

  <div id="dashboard-data"
       data-daily-labels='@json($dailyStats->keys())'
       data-daily-values='@json($dailyStats->values())'
       data-monthly-labels='@json($monthlyStats->keys())'
       data-monthly-values='@json($monthlyStats->values())'>
  </div>

  <div class="row">
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header bg-primary text-white">عائدات اليوم حسب النوع</div>
        <div class="card-body">
          <canvas id="dailyChart"></canvas>
        </div>
      </div>
    </div>

    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header bg-success text-white">عائدات الشهر حسب الموظف</div>
        <div class="card-body">
          <canvas id="monthlyChart"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const el = document.getElementById('dashboard-data');
    const dailyLabels = JSON.parse(el.dataset.dailyLabels);
    const dailyData = JSON.parse(el.dataset.dailyValues);
    const monthlyLabels = JSON.parse(el.dataset.monthlyLabels);
    const monthlyData = JSON.parse(el.dataset.monthlyValues);

    // Daily Chart
    new Chart(document.getElementById('dailyChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: dailyLabels,
            datasets: [{
                label: 'عدد العائديات',
                data: dailyData,
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive:true,
            plugins: { legend: { display: false }, title: { display: true, text: 'عائدات اليوم حسب النوع' } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // Monthly Chart
    new Chart(document.getElementById('monthlyChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: monthlyLabels,
            datasets: [{
                label: 'عدد العائديات',
                data: monthlyData,
                backgroundColor: 'rgba(75, 192, 192, 0.6)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive:true,
            plugins: { legend: { display: false }, title: { display: true, text: 'عائدات الشهر الحالي حسب الموظف' } },
            scales: { y: { beginAtZero: true } }
        }
    });
</script>
@endsection
