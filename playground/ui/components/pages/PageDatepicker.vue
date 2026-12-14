<template>
    <div class="page-datepicker">
        <h1>Datepicker</h1>

        <div class="e-form-rows">
            <div class="e-form-row">
                <label for="date">Date</label>
                <e-datepicker ref="single" id="date" v-model="date" :config="dateConfig"></e-datepicker>
                <p>
                    Value: <code>{{ date || '–' }}</code>
                    <button type="button" @click="date = '2026-12-24'">Set 24.12. by v-model</button>
                    <button type="button" @click="single?.api?.open()">Open by api</button>
                </p>
            </div>

            <div class="e-form-row">
                <label for="datetime">Date with time</label>
                <e-datepicker id="datetime" v-model="dateTime" :config="dateTimeConfig"></e-datepicker>
                <p>Value: <code>{{ dateTime || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="week">Week</label>
                <e-datepicker id="week" v-model="week" :config="weekConfig"></e-datepicker>
                <p>Value: <code>{{ week || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="time">Time</label>
                <e-datepicker id="time" v-model="time" :config="timeConfig"></e-datepicker>
                <p>Value: <code>{{ time || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="date-range">Date range</label>
                <e-datepicker id="date-range" v-model="dateRange" :config="dateRangeConfig"></e-datepicker>
                <p>Value: <code>{{ dateRange.join(' / ') }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="datetime-range">Date and time range</label>
                <e-datepicker id="datetime-range" v-model="dateTimeRange" :config="dateTimeRangeConfig"></e-datepicker>
                <p>Value: <code>{{ dateTimeRange.join(' / ') }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="week-range">Week range</label>
                <e-datepicker id="week-range" v-model="weekRange" :config="weekRangeConfig"></e-datepicker>
                <p>Value: <code>{{ weekRange.join(' / ') }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="time-range">Time range</label>
                <e-datepicker id="time-range" v-model="timeRange" :config="timeRangeConfig"></e-datepicker>
                <p>Value: <code>{{ timeRange.join(' / ') }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="night-shift">Time range over midnight (night shift, 20:00 – 08:00)</label>
                <e-datepicker id="night-shift" v-model="nightShift" :config="nightShiftConfig"></e-datepicker>
                <p>Value: <code>{{ nightShift.join(' / ') }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="inline">Inline</label>
                <e-datepicker id="inline" v-model="inline" :config="inlineConfig"></e-datepicker>
                <p>Value: <code>{{ inline || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="inline-datetime">Inline with time</label>
                <e-datepicker id="inline-datetime" v-model="inlineDateTime" :config="inlineDateTimeConfig"></e-datepicker>
                <p>Value: <code>{{ inlineDateTime || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="inline-week">Inline week</label>
                <e-datepicker id="inline-week" v-model="inlineWeek" :config="inlineWeekConfig"></e-datepicker>
                <p>Value: <code>{{ inlineWeek || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="inline-range">Inline date range</label>
                <e-datepicker id="inline-range" v-model="inlineRange" :config="inlineRangeConfig"></e-datepicker>
                <p>Value: <code>{{ inlineRange.join(' / ') }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="inline-time-range">Inline time range</label>
                <e-datepicker id="inline-time-range" v-model="inlineTimeRange" :config="inlineTimeRangeConfig"></e-datepicker>
                <p>Value: <code>{{ inlineTimeRange.join(' / ') }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="limited">Only workdays in the next 60 days</label>
                <e-datepicker id="limited" v-model="limited" :config="limitedConfig"></e-datepicker>
                <p>Value: <code>{{ limited || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="opening">Opening hours 08:30 – 18:00, 15 minute steps</label>
                <e-datepicker id="opening" v-model="opening" :config="openingConfig"></e-datepicker>
                <p>Value: <code>{{ opening || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="german">German locale</label>
                <e-datepicker id="german" v-model="german" :config="germanConfig"></e-datepicker>
                <p>Value: <code>{{ german || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="disabled">Disabled</label>
                <e-datepicker id="disabled" model-value="2026-01-01" disabled></e-datepicker>
            </div>
        </div>

        <h2>Keyboard and typing</h2>
        <ul class="page-datepicker__hints">
            <li><kbd>↓</kbd> opens, arrows move the day, <kbd>PgUp</kbd>/<kbd>PgDn</kbd> the month (with <kbd>Shift</kbd> the year), <kbd>Enter</kbd> picks. Inline: click or tab into the calendar first</li>
            <li>Click the month title to jump to month and year</li>
            <li>Type a date in the format of the locale, separators are optional: <code>24.12.2026</code>, <code>241226</code>, <code>24.12</code> (current year), <code>+3</code> (in 3 days)</li>
            <li>Times: <code>14:30</code>, <code>1430</code>, <code>14</code></li>
            <li>Ranges: click start, then end. Type both ends separated by <code> - </code>, <code>–</code> or <code>to</code>: <code>1.12 - 7.12</code>, <code>9 - 1730</code></li>
            <li>Ranges with time: the boxes on top show which end the hour and minute columns change, picking a start minute moves on to the end</li>
            <li>Weeks: <code>50</code> (current year), <code>50 2027</code>, <code>2027-W02</code>, <code>+1</code> or any date of the week</li>
        </ul>
    </div>
</template>

<script lang="ts" setup>
import {ref} from "vue";
import {DatepickerOptionsInput, EDatepicker} from "@enhavo/ui/datepicker";

const isoDate = (date: Date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
const inDays = (days: number) => {
    const date = new Date();
    date.setDate(date.getDate() + days);
    return isoDate(date);
};

const date = ref('');
const dateTime = ref('2026-12-08T09:30');
const week = ref('');
const time = ref('');
const limited = ref('');
const opening = ref('');
const german = ref('');
const inline = ref('');
const inlineDateTime = ref('');
const inlineWeek = ref('');
const dateRange = ref(['', '']);
const dateTimeRange = ref(['2026-12-08T09:00', '2026-12-10T17:30']);
const weekRange = ref(['', '']);
const timeRange = ref(['', '']);
const inlineRange = ref(['', '']);
const inlineTimeRange = ref(['09:00', '17:00']);
const nightShift = ref(['22:00', '06:00']);

const single = ref<InstanceType<typeof EDatepicker>>();

const dateConfig: DatepickerOptionsInput = {placeholder: 'Choose a date', clearable: true};
const dateTimeConfig: DatepickerOptionsInput = {time: true, clearable: true};
const weekConfig: DatepickerOptionsInput = {type: 'week', placeholder: 'Choose a week', clearable: true};
const timeConfig: DatepickerOptionsInput = {type: 'time', clearable: true};
const inlineConfig: DatepickerOptionsInput = {inline: true, clearable: true};
const inlineDateTimeConfig: DatepickerOptionsInput = {inline: true, time: true, minuteStep: 15};
const inlineWeekConfig: DatepickerOptionsInput = {type: 'week', inline: true};
const dateRangeConfig: DatepickerOptionsInput = {range: true, clearable: true};
const dateTimeRangeConfig: DatepickerOptionsInput = {range: true, time: true, minuteStep: 15, clearable: true};
const weekRangeConfig: DatepickerOptionsInput = {type: 'week', range: true, clearable: true};
const timeRangeConfig: DatepickerOptionsInput = {type: 'time', range: true, minuteStep: 15, clearable: true};
const nightShiftConfig: DatepickerOptionsInput = {type: 'time', range: true, overnight: true, min: '20:00', max: '08:00', minuteStep: 15, clearable: true};
const inlineRangeConfig: DatepickerOptionsInput = {range: true, inline: true, clearable: true};
const inlineTimeRangeConfig: DatepickerOptionsInput = {type: 'time', range: true, inline: true, minuteStep: 15};
const limitedConfig: DatepickerOptionsInput = {
    min: inDays(0),
    max: inDays(60),
    disabledDate: (date) => date.getDay() === 0 || date.getDay() === 6,
    weekNumbers: true,
};
const openingConfig: DatepickerOptionsInput = {type: 'time', min: '08:30', max: '18:00', minuteStep: 15};
const germanConfig: DatepickerOptionsInput = {
    locale: 'de',
    time: true,
    clearable: true,
    messages: {
        previous: 'Zurück',
        next: 'Weiter',
        chooseMonth: 'Monat und Jahr wählen',
        today: 'Heute',
        thisWeek: 'Diese Woche',
        now: 'Jetzt',
        clear: 'Leeren',
        weekShort: 'KW',
        hours: 'Std',
        minutes: 'Min',
        start: 'Von',
        end: 'Bis',
        nextDay: '+1 Tag',
        week: (week, year) => `KW ${week} / ${year}`,
    },
};
</script>

<style lang="scss">
.page-datepicker {
  h2 {margin:40px 0 12px;font-size:1.4rem;}
  kbd {padding:1px 5px;border:1px solid #ccc;border-radius:4px;font:inherit;font-size:12px;background:#f7f7f7;}
}
.page-datepicker__hints {display:flex;flex-direction:column;gap:6px;color:#444;}
</style>
