@extends('layouts.app')
@section('title')
    Главное
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i data-feather="gift" class="icon-sm mr-1"></i> Дни рождения
                    </h5>
                    <div id="today-birthdays">
                        <div class="text-center py-2">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                    <h6 class="text-muted mt-3 mb-2">Ближайшие 7 дней</h6>
                    <div id="upcoming-birthdays">
                        <div class="text-center py-2">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card mb-3" id="holiday-card" style="display: none;">
                <div class="card-body">
                    <h5 class="card-title mb-2">
                        <i data-feather="star" class="icon-sm mr-1"></i> Сегодня праздник
                    </h5>
                    <p id="holiday-name" class="mb-0 font-weight-bold text-primary" style="font-size: 1.1rem;"></p>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i data-feather="award" class="icon-sm mr-1"></i> Годовщины работы
                    </h5>
                    <div id="work-anniversaries">
                        <div class="text-center py-2">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script>
$(function() {
    feather.replace();
    $.get("{{ route('events.dashboard-widget') }}", function(data) {
        // Today birthdays
        if (data.today_birthdays.length > 0) {
            let html = data.today_birthdays.map(u => 
                `<div class="d-flex align-items-center mb-2"><span class="mr-2">🎂</span><strong>${u.name} ${u.surname}</strong></div>`
            ).join('');
            $('#today-birthdays').html(html);
        } else {
            $('#today-birthdays').html('<p class="text-muted mb-0">Сегодня нет именинников</p>');
        }

        // Upcoming
        if (data.upcoming_birthdays.length > 0) {
            let html = data.upcoming_birthdays.map(u => {
                const bd = new Date(u.birth_date);
                const day = String(bd.getDate()).padStart(2,'0') + '.' + String(bd.getMonth()+1).padStart(2,'0');
                return `<div class="d-flex align-items-center mb-1"><span class="text-muted mr-2">${day}</span>${u.name} ${u.surname}</div>`;
            }).join('');
            $('#upcoming-birthdays').html(html);
        } else {
            $('#upcoming-birthdays').html('<p class="text-muted mb-0">Нет ближайших</p>');
        }

        // Holiday
        if (data.holiday) {
            $('#holiday-name').text(data.holiday.name);
            $('#holiday-card').show();
        }

        // Work anniversaries
        if (data.work_anniversaries.length > 0) {
            let html = data.work_anniversaries.map(u =>
                `<div class="d-flex align-items-center mb-2"><span class="mr-2">🏆</span><strong>${u.name} ${u.surname}</strong> — ${u.years} лет</div>`
            ).join('');
            $('#work-anniversaries').html(html);
        } else {
            $('#work-anniversaries').html('<p class="text-muted mb-0">Сегодня нет годовщин</p>');
        }
    });
});
</script>
@endpush
