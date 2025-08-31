(function($) {
    'use strict';
    
    class PoolSessionsAdmin {
        constructor() {
            this.currentYear = 1404;
            this.currentMonth = 6;
            this.currentGender = 'all';
            this.currentService = '*';
            this.sessions = [];
            
            this.init();
        }
        
        init() {
            this.setupEventListeners();
            this.loadServices();
            this.renderCalendar();
        }
        
        setupEventListeners() {
            // Date and filter changes
            $('#psj-month, #psj-year, #psj-gender, #psj-service').on('change', () => {
                this.updateCalendar();
            });
            
            // Modal close
            $('.psj-modal-close').on('click', () => {
                this.closeModal();
            });
            
            // Click outside modal to close
            $(window).on('click', (e) => {
                if ($(e.target).hasClass('psj-modal')) {
                    this.closeModal();
                }
            });
            
            // Add session form
            $('#psj-add-session-form').on('submit', (e) => {
                e.preventDefault();
                this.addSession();
            });
            
            // Import form
            $('#psj-import-form').on('submit', (e) => {
                e.preventDefault();
                this.handleImport();
            });
        }
        
        async loadServices() {
            try {
                const response = await fetch(psjAdmin.restUrl + 'services', {
                    headers: {
                        'X-WP-Nonce': psjAdmin.nonce
                    }
                });
                
                if (response.ok) {
                    const services = await response.json();
                    this.populateServiceSelect(services);
                }
            } catch (error) {
                console.error('Error loading services:', error);
            }
        }
        
        populateServiceSelect(services) {
            const select = $('#psj-service');
            select.find('option:not(:first)').remove();
            
            services.forEach(service => {
                select.append(`<option value="${service.slug}">${service.name}</option>`);
            });
        }
        
        updateCalendar() {
            this.currentYear = parseInt($('#psj-year').val());
            this.currentMonth = parseInt($('#psj-month').val());
            this.currentGender = $('#psj-gender').val();
            this.currentService = $('#psj-service').val();
            
            this.renderCalendar();
        }
        
        renderCalendar() {
            const calendarContainer = $('#psj-calendar-admin');
            const jalali = this.getJalaliCalendar();
            
            let html = '<div class="psj-calendar-grid">';
            
            // Header
            html += '<div class="psj-calendar-header">';
            const weekDays = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه'];
            weekDays.forEach(day => {
                html += `<div>${day}</div>`;
            });
            html += '</div>';
            
            // Days
            const monthLength = this.getJalaliMonthLength(this.currentYear, this.currentMonth);
            const firstDayOfWeek = this.getJalaliDayOfWeek(this.currentYear, this.currentMonth, 1);
            
            // Empty cells for first week
            for (let i = 0; i < firstDayOfWeek; i++) {
                html += '<div class="psj-calendar-day empty"></div>';
            }
            
            // Days of month
            for (let day = 1; day <= monthLength; day++) {
                const isToday = this.isToday(this.currentYear, this.currentMonth, day);
                const dayClass = isToday ? 'psj-calendar-day today' : 'psj-calendar-day';
                
                html += `<div class="${dayClass}" data-day="${day}" onclick="psjAdmin.openDayModal(${day})">`;
                html += `<div class="psj-day-number">${day}</div>`;
                html += '<div class="psj-events"></div>';
                html += '</div>';
            }
            
            html += '</div>';
            calendarContainer.html(html);
            
            // Load sessions
            this.loadSessions();
        }
        
        async loadSessions() {
            try {
                const url = new URL(psjAdmin.restUrl + 'sessions');
                url.searchParams.set('year', this.currentYear);
                url.searchParams.set('month', this.currentMonth);
                url.searchParams.set('gender', this.currentGender);
                url.searchParams.set('service', this.currentService);
                
                const response = await fetch(url, {
                    headers: {
                        'X-WP-Nonce': psjAdmin.nonce
                    }
                });
                
                if (response.ok) {
                    this.sessions = await response.json();
                    this.renderSessions();
                }
            } catch (error) {
                console.error('Error loading sessions:', error);
            }
        }
        
        renderSessions() {
            $('.psj-events').empty();
            
            this.sessions.forEach(session => {
                const day = this.getDayFromDateTime(session.start);
                const dayElement = $(`[data-day="${day}"] .psj-events`);
                
                if (dayElement.length) {
                    const eventHtml = this.createEventHtml(session);
                    dayElement.append(eventHtml);
                }
            });
        }
        
        createEventHtml(session) {
            const startTime = this.formatTime(session.start);
            const endTime = this.formatTime(session.end);
            const eventClass = `psj-event ${session.gender}`;
            
            let html = `<div class="psj-event-item" data-session-id="${session.id}">`;
            html += `<div class="psj-event ${eventClass}">`;
            html += `${startTime}–${endTime} • ${session.service}`;
            html += '</div>';
            html += '</div>';
            
            return html;
        }
        
        openDayModal(day) {
            const dateStr = `${this.currentYear}-${String(this.currentMonth).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const daySessions = this.getDaySessions(day);
            
            $('#psj-modal-date').text(this.formatJalaliDate(this.currentYear, this.currentMonth, day));
            this.renderDaySessions(daySessions);
            $('#psj-session-modal').show();
        }
        
        closeModal() {
            $('#psj-session-modal').hide();
            $('#psj-add-session-form')[0].reset();
        }
        
        getDaySessions(day) {
            return this.sessions.filter(session => {
                const sessionDay = this.getDayFromDateTime(session.start);
                return sessionDay === day;
            });
        }
        
        renderDaySessions(sessions) {
            const container = $('#psj-sessions-list');
            
            if (sessions.length === 0) {
                container.html('<p>هیچ سانسی برای این روز ثبت نشده است.</p>');
                return;
            }
            
            let html = '';
            sessions.forEach(session => {
                const startTime = this.formatTime(session.start);
                const endTime = this.formatTime(session.end);
                
                html += '<div class="psj-session-item">';
                html += '<div class="psj-session-info">';
                html += `<div class="psj-session-time">${startTime}–${endTime}</div>`;
                html += `<div class="psj-session-details">${session.service} • ${this.getGenderText(session.gender)}`;
                if (session.note) html += ` • ${session.note}`;
                if (session.capacity) html += ` • ظرفیت: ${session.capacity}`;
                html += '</div>';
                html += '</div>';
                html += '<div class="psj-session-actions">';
                html += `<button class="psj-btn-edit" onclick="psjAdmin.editSession(${session.id})">ویرایش</button>`;
                html += `<button class="psj-btn-delete" onclick="psjAdmin.deleteSession(${session.id})">حذف</button>`;
                html += '</div>';
                html += '</div>';
            });
            
            container.html(html);
        }
        
        async addSession() {
            const formData = new FormData($('#psj-add-session-form')[0]);
            const date = $('#psj-modal-date').text();
            const [year, month, day] = this.parseJalaliDate(date);
            
            const session = {
                start: this.createDateTime(year, month, day, formData.get('start_time')),
                end: this.createDateTime(year, month, day, formData.get('end_time')),
                gender: formData.get('gender'),
                service: formData.get('service'),
                note: formData.get('note'),
                capacity: parseInt(formData.get('capacity')) || null
            };
            
            try {
                const response = await fetch(psjAdmin.restUrl + `day/${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': psjAdmin.nonce
                    },
                    body: JSON.stringify({
                        sessions: [session]
                    })
                });
                
                if (response.ok) {
                    this.closeModal();
                    this.updateCalendar();
                    alert('سانس با موفقیت اضافه شد.');
                } else {
                    alert('خطا در ذخیره سانس.');
                }
            } catch (error) {
                console.error('Error adding session:', error);
                alert('خطا در ذخیره سانس.');
            }
        }
        
        async handleImport() {
            const formData = new FormData($('#psj-import-form')[0]);
            
            try {
                const response = await fetch(psjAdmin.ajaxUrl, {
                    method: 'POST',
                    body: formData
                });
                
                if (response.ok) {
                    const result = await response.json();
                    if (result.success) {
                        alert('فایل با موفقیت ایمپورت شد.');
                        this.updateCalendar();
                    } else {
                        alert('خطا در ایمپورت فایل.');
                    }
                }
            } catch (error) {
                console.error('Error importing file:', error);
                alert('خطا در ایمپورت فایل.');
            }
        }
        
        // Helper methods
        getJalaliMonthLength(year, month) {
            if (month <= 6) return 31;
            if (month <= 11) return 30;
            if (month == 12) {
                const leap = ((year + 1) % 33 % 4 == 1) ? 1 : 0;
                return leap ? 30 : 29;
            }
            return 0;
        }
        
        getJalaliDayOfWeek(year, month, day) {
            return (day + month * 30) % 7;
        }
        
        isToday(year, month, day) {
            const today = new Date();
            const jalali = this.gregorianToJalali(today.getFullYear(), today.getMonth() + 1, today.getDate());
            return jalali[0] === year && jalali[1] === month && jalali[2] === day;
        }
        
        gregorianToJalali(gy, gm, gd) {
            const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
            const gy2 = (gm > 2) ? (gy + 1) : gy;
            const days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + g_d_m[gm - 1];
            const jy = -1595 + (33 * Math.floor(days / 12053));
            const days2 = days % 12053;
            const jy2 = jy + 4 * Math.floor(days2 / 1461);
            const days3 = days2 % 1461;
            const jy3 = jy2 + Math.floor((days3 - 1) / 365);
            const days4 = (days3 > 365) ? ((days3 - 1) % 365) : days3;
            const jm = (days4 < 186) ? 1 + Math.floor(days4 / 31) : 7 + Math.floor((days4 - 186) / 30);
            const jd = 1 + ((days4 < 186) ? (days4 % 31) : ((days4 - 186) % 30));
            return [jy3, jm, jd];
        }
        
        getDayFromDateTime(datetime) {
            const date = new Date(datetime);
            const jalali = this.gregorianToJalali(date.getFullYear(), date.getMonth() + 1, date.getDate());
            return jalali[2];
        }
        
        formatTime(datetime) {
            const date = new Date(datetime);
            return date.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
        }
        
        formatJalaliDate(year, month, day) {
            const months = ['', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
            return `${day} ${months[month]} ${year}`;
        }
        
        parseJalaliDate(dateStr) {
            // Parse "15 خرداد 1404" format
            const parts = dateStr.split(' ');
            const day = parseInt(parts[0]);
            const month = this.getMonthNumber(parts[1]);
            const year = parseInt(parts[2]);
            return [year, month, day];
        }
        
        getMonthNumber(monthName) {
            const months = {
                'فروردین': 1, 'اردیبهشت': 2, 'خرداد': 3, 'تیر': 4, 'مرداد': 5, 'شهریور': 6,
                'مهر': 7, 'آبان': 8, 'آذر': 9, 'دی': 10, 'بهمن': 11, 'اسفند': 12
            };
            return months[monthName] || 1;
        }
        
        createDateTime(year, month, day, time) {
            const [hours, minutes] = time.split(':');
            const gregorian = this.jalaliToGregorian(year, month, day);
            return `${gregorian[0]}-${String(gregorian[1]).padStart(2, '0')}-${String(gregorian[2]).padStart(2, '0')}T${hours}:${minutes}:00`;
        }
        
        jalaliToGregorian(jy, jm, jd) {
            const gy = (jy <= 979) ? 621 : 1600;
            const jy2 = jy - (jy <= 979 ? 0 : 979);
            const days = (365 * jy2) + (Math.floor(jy2 / 33) * 8) + (Math.floor(((jy2 % 33) + 3) / 4)) + 78 + jd + ((jm < 7) ? ((jm - 1) * 31) : (((jm - 7) * 30) + 186));
            const gy2 = gy + 400 * Math.floor(days / 150581);
            const days2 = days % 150581;
            const gy3 = gy2 + 100 * Math.floor(days2 / 36524);
            const days3 = days2 % 36524;
            const gy4 = gy3 + 4 * Math.floor(days3 / 1461);
            const days4 = days3 % 1461;
            const gy5 = gy4 + Math.floor((days4 - 1) / 365);
            const days5 = (days5 > 365) ? ((days5 - 1) % 365) : days5;
            const gm = (days5 < 186) ? 1 + Math.floor(days5 / 31) : 7 + Math.floor((days5 - 186) / 30);
            const gd = 1 + ((days5 < 186) ? (days5 % 31) : ((days5 - 186) % 30));
            return [gy5, gm, gd];
        }
        
        getGenderText(gender) {
            const genders = {
                'male': 'آقایان',
                'female': 'بانوان',
                'all': 'همه'
            };
            return genders[gender] || gender;
        }
        
        getJalaliCalendar() {
            return {};
        }
    }
    
    // Initialize admin when DOM is ready
    $(document).ready(function() {
        window.psjAdmin = new PoolSessionsAdmin();
    });
    
})(jQuery);
