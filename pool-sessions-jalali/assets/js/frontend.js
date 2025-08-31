(function($) {
    'use strict';
    
    class PoolSessionsCalendar {
        constructor(container) {
            this.container = container;
            this.currentYear = parseInt(container.data('year')) || 1404;
            this.currentMonth = parseInt(container.data('month')) || 6;
            this.currentGender = container.data('gender') || 'all';
            this.currentService = container.data('service') || '*';
            this.sessions = [];
            
            this.init();
        }
        
        init() {
            this.setupEventListeners();
            this.loadServices();
            this.renderCalendar();
        }
        
        setupEventListeners() {
            // Gender toggle
            this.container.on('click', '.psj-toggle-btn', (e) => {
                e.preventDefault();
                const gender = $(e.target).data('gender');
                this.setGender(gender);
            });
            
            // Service select
            this.container.on('change', '.psj-service-select', (e) => {
                const service = $(e.target).val();
                this.setService(service);
            });
            
            // Year/Month select
            this.container.on('change', '.psj-year-select, .psj-month-select', (e) => {
                const year = parseInt($('.psj-year-select').val());
                const month = parseInt($('.psj-month-select').val());
                this.setDate(year, month);
            });
            
            // Event click
            this.container.on('click', '.psj-event', (e) => {
                e.preventDefault();
                this.toggleEventNote(e.target);
            });
        }
        
        setGender(gender) {
            this.currentGender = gender;
            $('.psj-toggle-btn').removeClass('active');
            $(`.psj-toggle-btn[data-gender="${gender}"]`).addClass('active');
            this.loadSessions();
        }
        
        setService(service) {
            this.currentService = service;
            this.loadSessions();
        }
        
        setDate(year, month) {
            this.currentYear = year;
            this.currentMonth = month;
            this.renderCalendar();
            this.loadSessions();
        }
        
        async loadServices() {
            try {
                const response = await fetch(psjFrontend.restUrl + 'services', {
                    headers: {
                        'X-WP-Nonce': psjFrontend.nonce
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
            const select = this.container.find('.psj-service-select');
            select.find('option:not(:first)').remove();
            
            services.forEach(service => {
                select.append(`<option value="${service.slug}">${service.name}</option>`);
            });
        }
        
        async loadSessions() {
            try {
                const url = new URL(psjFrontend.restUrl + 'sessions');
                url.searchParams.set('year', this.currentYear);
                url.searchParams.set('month', this.currentMonth);
                url.searchParams.set('gender', this.currentGender);
                url.searchParams.set('service', this.currentService);
                
                const response = await fetch(url, {
                    headers: {
                        'X-WP-Nonce': psjFrontend.nonce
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
        
        renderCalendar() {
            const calendarContainer = this.container.find('.psj-calendar-container');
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
                
                html += `<div class="${dayClass}" data-day="${day}">`;
                html += `<div class="psj-day-number">${day}</div>`;
                html += '<div class="psj-events"></div>';
                html += '</div>';
            }
            
            html += '</div>';
            calendarContainer.html(html);
            
            // Load sessions after calendar is rendered
            this.loadSessions();
        }
        
        renderSessions() {
            this.container.find('.psj-events').empty();
            
            this.sessions.forEach(session => {
                const day = this.getDayFromDateTime(session.start);
                const dayElement = this.container.find(`[data-day="${day}"] .psj-events`);
                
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
            const noteId = `psj-note-${session.id}`;
            
            let html = `<div class="${eventClass}" role="button" tabindex="0" aria-expanded="false" aria-controls="${noteId}">`;
            html += `${startTime}–${endTime} • ${session.service}`;
            html += '</div>';
            
            if (session.note) {
                html += `<div id="${noteId}" class="psj-note">${session.note}</div>`;
            }
            
            return html;
        }
        
        toggleEventNote(eventElement) {
            const $event = $(eventElement);
            const isExpanded = $event.attr('aria-expanded') === 'true';
            
            $event.attr('aria-expanded', !isExpanded);
        }
        
        // Jalali calendar helper methods
        getJalaliCalendar() {
            // This would be implemented with the Jalali class
            return {};
        }
        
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
            // Simplified implementation
            return (day + month * 30) % 7;
        }
        
        isToday(year, month, day) {
            const today = new Date();
            const jalali = this.gregorianToJalali(today.getFullYear(), today.getMonth() + 1, today.getDate());
            return jalali[0] === year && jalali[1] === month && jalali[2] === day;
        }
        
        gregorianToJalali(gy, gm, gd) {
            // Simplified conversion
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
    }
    
    // Initialize calendar when DOM is ready
    $(document).ready(function() {
        $('.psj-calendar').each(function() {
            new PoolSessionsCalendar($(this));
        });
    });
    
})(jQuery);
