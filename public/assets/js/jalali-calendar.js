(function($) {
    'use strict';
    
    class JalaliCalendar {
        constructor(element, options) {
            this.element = element;
            this.options = $.extend({}, JalaliCalendar.defaults, options);
            this.currentDate = new Date();
            this.selectedDate = null;
            this.init();
        }
        
        init() {
            this.createCalendar();
            this.bindEvents();
        }
        
        createCalendar() {
            const today = new Date();
            const jalaliDate = this.gregorianToJalali(today.getFullYear(), today.getMonth() + 1, today.getDate());
            
            this.element.html(`
                <div class="jalali-calendar">
                    <div class="calendar-header">
                        <button type="button" class="nav-btn prev-year">&lt;&lt;</button>
                        <button type="button" class="nav-btn prev-month">&lt;</button>
                        <span class="current-month">${this.getJalaliMonthName(jalaliDate.month)} ${jalaliDate.year}</span>
                        <button type="button" class="nav-btn next-month">&gt;</button>
                        <button type="button" class="nav-btn next-year">&gt;&gt;</button>
                    </div>
                    <div class="calendar-weekdays">
                        ${this.getWeekDays().map(day => `<div class="weekday">${day}</div>`).join('')}
                    </div>
                    <div class="calendar-days"></div>
                </div>
            `);
            
            this.updateCalendar();
        }
        
        updateCalendar() {
            const jalaliDate = this.gregorianToJalali(
                this.currentDate.getFullYear(),
                this.currentDate.getMonth() + 1,
                this.currentDate.getDate()
            );
            
            $('.current-month', this.element).text(`${this.getJalaliMonthName(jalaliDate.month)} ${jalaliDate.year}`);
            
            const daysContainer = $('.calendar-days', this.element);
            daysContainer.empty();
            
            const firstDayOfMonth = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth(), 1);
            const lastDayOfMonth = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth() + 1, 0);
            
            const firstJalali = this.gregorianToJalali(firstDayOfMonth.getFullYear(), firstDayOfMonth.getMonth() + 1, firstDayOfMonth.getDate());
            const lastJalali = this.gregorianToJalali(lastDayOfMonth.getFullYear(), lastDayOfMonth.getMonth() + 1, lastDayOfMonth.getDate());
            
            // Get weekday of first day (0 = Saturday, 6 = Friday)
            const firstDayWeekday = (firstDayOfMonth.getDay() + 1) % 7;
            
            // Add empty cells for days before the first day of month
            for (let i = 0; i < firstDayWeekday; i++) {
                daysContainer.append('<div class="day empty"></div>');
            }
            
            // Add days of the month
            for (let day = 1; day <= lastJalali.day; day++) {
                const dayElement = $(`<div class="day" data-day="${day}">${this.toPersianNumbers(day)}</div>`);
                
                // Check if this day is today
                const todayJalali = this.gregorianToJalali(
                    new Date().getFullYear(),
                    new Date().getMonth() + 1,
                    new Date().getDate()
                );
                
                if (jalaliDate.year === todayJalali.year && 
                    jalaliDate.month === todayJalali.month && 
                    day === todayJalali.day) {
                    dayElement.addClass('today');
                }
                
                // Check if this day is selected
                if (this.selectedDate && 
                    this.selectedDate.jalali.year === jalaliDate.year &&
                    this.selectedDate.jalali.month === jalaliDate.month &&
                    this.selectedDate.jalali.day === day) {
                    dayElement.addClass('selected');
                }
                
                // Check if this day is available for booking
                if (this.options.availableDates) {
                    const gregorianDate = this.jalaliToGregorian(jalaliDate.year, jalaliDate.month, day);
                    const dateString = `${gregorianDate.year}-${String(gregorianDate.month).padStart(2, '0')}-${String(gregorianDate.day).padStart(2, '0')}`;
                    
                    if (this.options.availableDates.includes(dateString)) {
                        dayElement.addClass('available');
                    } else {
                        dayElement.addClass('unavailable');
                    }
                }
                
                daysContainer.append(dayElement);
            }
        }
        
        bindEvents() {
            const self = this;
            
            // Navigation buttons
            $('.prev-year', this.element).on('click', function() {
                self.currentDate.setFullYear(self.currentDate.getFullYear() - 1);
                self.updateCalendar();
            });
            
            $('.prev-month', this.element).on('click', function() {
                self.currentDate.setMonth(self.currentDate.getMonth() - 1);
                self.updateCalendar();
            });
            
            $('.next-month', this.element).on('click', function() {
                self.currentDate.setMonth(self.currentDate.getMonth() + 1);
                self.updateCalendar();
            });
            
            $('.next-year', this.element).on('click', function() {
                self.currentDate.setFullYear(self.currentDate.getFullYear() + 1);
                self.updateCalendar();
            });
            
            // Day selection
            $(this.element).on('click', '.day:not(.empty):not(.unavailable)', function() {
                const day = parseInt($(this).data('day'));
                const jalaliDate = self.gregorianToJalali(
                    self.currentDate.getFullYear(),
                    self.currentDate.getMonth() + 1,
                    self.currentDate.getDate()
                );
                
                const gregorianDate = self.jalaliToGregorian(jalaliDate.year, jalaliDate.month, day);
                
                self.selectedDate = {
                    jalali: { year: jalaliDate.year, month: jalaliDate.month, day: day },
                    gregorian: {
                        year: gregorianDate.year,
                        month: gregorianDate.month,
                        day: gregorianDate.day,
                        date: `${gregorianDate.year}-${String(gregorianDate.month).padStart(2, '0')}-${String(gregorianDate.day).padStart(2, '0')}`
                    }
                };
                
                // Update UI
                $('.day', self.element).removeClass('selected');
                $(this).addClass('selected');
                
                // Trigger change event
                self.element.trigger('dateSelected', [self.selectedDate]);
            });
        }
        
        getWeekDays() {
            return ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
        }
        
        getJalaliMonthName(month) {
            const months = [
                'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
                'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
            ];
            return months[month - 1] || '';
        }
        
        toPersianNumbers(number) {
            const persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            return number.toString().replace(/\d/g, digit => persianDigits[parseInt(digit)]);
        }
        
        // Gregorian to Jalali conversion
        gregorianToJalali(gy, gm, gd) {
            const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
            let jy = (gy <= 1600) ? 0 : 979;
            gy -= (gy <= 1600) ? 621 : 1600;
            let gy2 = (gm > 2) ? (gy + 1) : gy;
            let days = (365 * gy) + (parseInt((gy2 + 3) / 4)) - (parseInt((gy2 + 99) / 100)) + 
                      (parseInt((gy2 + 399) / 400)) - 80 + gd + g_d_m[gm - 1];
            jy += 33 * (parseInt(days / 12053)); 
            days %= 12053;
            jy += 4 * (parseInt(days / 1461));
            days %= 1461;
            jy += parseInt((days - 1) / 365);
            if (days > 365) days = (days - 1) % 365;
            let jm = (days < 186) ? 1 + parseInt(days / 31) : 7 + parseInt((days - 186) / 30);
            let jd = 1 + ((days < 186) ? (days % 31) : ((days - 186) % 30));
            
            return {
                year: jy,
                month: jm,
                day: jd
            };
        }
        
        // Jalali to Gregorian conversion
        jalaliToGregorian(jy, jm, jd) {
            jy += 1595;
            let days = -355668 + (365 * jy) + (parseInt(jy / 33) * 8) + parseInt(((jy % 33) + 3) / 4) + jd + 
                      ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
            let gy = 400 * parseInt(days / 146097);
            days %= 146097;
            if (days > 36524) {
                gy += 100 * parseInt(--days / 36524);
                days %= 36524;
                if (days >= 365) days++;
            }
            gy += 4 * parseInt(days / 1461);
            days %= 1461;
            if (days > 365) {
                gy += parseInt((days - 1) / 365);
                days = (days - 1) % 365;
            }
            let gd = days + 1;
            const sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
            let gm;
            for (gm = 0; gm < 13; gm++) {
                let v = sal_a[gm];
                if (gd <= v) break;
                gd -= v;
            }
            
            return {
                year: gy,
                month: gm,
                day: gd
            };
        }
        
        getSelectedDate() {
            return this.selectedDate;
        }
        
        setAvailableDates(dates) {
            this.options.availableDates = dates;
            this.updateCalendar();
        }
    }
    
    JalaliCalendar.defaults = {
        availableDates: [],
        onDateSelect: null
    };
    
    // jQuery plugin
    $.fn.jalaliCalendar = function(options) {
        return this.each(function() {
            if (!$.data(this, 'jalaliCalendar')) {
                $.data(this, 'jalaliCalendar', new JalaliCalendar($(this), options));
            }
        });
    };
    
})(jQuery);