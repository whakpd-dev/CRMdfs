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
        function pluralYears(n) {
            var m10 = n % 10, m100 = n % 100;
            if (m10 === 1 && m100 !== 11) return 'год';
            if (m10 >= 2 && m10 <= 4 && (m100 < 10 || m100 >= 20)) return 'года';
            return 'лет';
        }
        function calcAge(birthDate) {
            var bd = new Date(birthDate), today = new Date();
            var age = today.getFullYear() - bd.getFullYear();
            if (today.getMonth() < bd.getMonth() || (today.getMonth() === bd.getMonth() && today.getDate() < bd.getDate())) age--;
            return age;
        }

        if (data.today_birthdays.length > 0) {
            let html = data.today_birthdays.map(u => {
                var age = calcAge(u.birth_date);
                var pos = u.position ? `<span class="text-muted ml-1">(${u.position})</span>` : '';
                return `<div class="d-flex align-items-center mb-2"><span class="mr-2">🎂</span><strong>${u.name} ${u.surname}</strong>${pos}<span class="badge badge-light ml-2">${age} ${pluralYears(age)}</span></div>`;
            }).join('');
            $('#today-birthdays').html(html);
        } else {
            $('#today-birthdays').html('<p class="text-muted mb-0">Сегодня нет именинников</p>');
        }

        if (data.upcoming_birthdays.length > 0) {
            let html = data.upcoming_birthdays.map(u => {
                const bd = new Date(u.birth_date);
                const day = String(bd.getDate()).padStart(2,'0') + '.' + String(bd.getMonth()+1).padStart(2,'0');
                var pos = u.position ? ` (${u.position})` : '';
                return `<div class="d-flex align-items-center mb-1"><span class="text-muted mr-2" style="min-width:45px;flex-shrink:0">${day}</span><span>${u.name} ${u.surname}</span><span class="text-muted ml-1">${pos}</span></div>`;
            }).join('');
            $('#upcoming-birthdays').html(html);
        } else {
            $('#upcoming-birthdays').html('<p class="text-muted mb-0">Нет ближайших</p>');
        }

        if (data.holiday) {
            $('#holiday-name').text(data.holiday.name);
            $('#holiday-card').show();
        }

        if (data.work_anniversaries.length > 0) {
            let html = data.work_anniversaries.map(u => {
                var pos = u.position ? `<span class="text-muted ml-1">(${u.position})</span>` : '';
                return `<div class="d-flex align-items-center mb-2"><span class="mr-2">🏆</span><strong>${u.name} ${u.surname}</strong>${pos}<span class="badge badge-light ml-2">${u.years} ${pluralYears(u.years)}</span></div>`;
            }).join('');
            $('#work-anniversaries').html(html);
        } else {
            $('#work-anniversaries').html('<p class="text-muted mb-0">Сегодня нет годовщин</p>');
        }
    });
});
</script>
@endpush
