import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
import notifications from './notifications'
import attendanceRequests from './attendance-requests'
import backupAttendance from './backup-attendance'
import quotaEarlyLeave from './quota-early-leave'
import pushDevices from './push-devices'
import schedules from './schedules'
import companySavings from './company-savings'
import exitChecklist from './exit-checklist'
import businessTrips from './business-trips'
import reimbursements from './reimbursements'
import announcements from './announcements'
import surveys from './surveys'
import assets from './assets'
import reprimands from './reprimands'
import approvals from './approvals'
import performances from './performances'
import clientVisits from './client-visits'
import shiftChangeRequests from './shift-change-requests'
import attendanceLocation from './attendance-location'
/**
* @see \App\Http\Controllers\Api\Mobile\V1\PortalController::summary
* @see app/Http/Controllers/Api/Mobile/V1/PortalController.php:32
* @route '/api/mobile/v1/portal/summary'
*/
export const summary = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: summary.url(options),
    method: 'get',
})

summary.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/summary',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PortalController::summary
* @see app/Http/Controllers/Api/Mobile/V1/PortalController.php:32
* @route '/api/mobile/v1/portal/summary'
*/
summary.url = (options?: RouteQueryOptions) => {
    return summary.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PortalController::summary
* @see app/Http/Controllers/Api/Mobile/V1/PortalController.php:32
* @route '/api/mobile/v1/portal/summary'
*/
summary.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: summary.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PortalController::summary
* @see app/Http/Controllers/Api/Mobile/V1/PortalController.php:32
* @route '/api/mobile/v1/portal/summary'
*/
summary.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: summary.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PortalController::summary
* @see app/Http/Controllers/Api/Mobile/V1/PortalController.php:32
* @route '/api/mobile/v1/portal/summary'
*/
const summaryForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: summary.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PortalController::summary
* @see app/Http/Controllers/Api/Mobile/V1/PortalController.php:32
* @route '/api/mobile/v1/portal/summary'
*/
summaryForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: summary.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\PortalController::summary
* @see app/Http/Controllers/Api/Mobile/V1/PortalController.php:32
* @route '/api/mobile/v1/portal/summary'
*/
summaryForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: summary.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

summary.form = summaryForm

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:106
* @route '/api/mobile/v1/portal/attendance-policy'
*/
export const attendancePolicy = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attendancePolicy.url(options),
    method: 'get',
})

attendancePolicy.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/attendance-policy',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:106
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicy.url = (options?: RouteQueryOptions) => {
    return attendancePolicy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:106
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicy.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: attendancePolicy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:106
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicy.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: attendancePolicy.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:106
* @route '/api/mobile/v1/portal/attendance-policy'
*/
const attendancePolicyForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attendancePolicy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:106
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicyForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attendancePolicy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\Mobile\V1\AttendanceController::attendancePolicy
* @see app/Http/Controllers/Api/Mobile/V1/AttendanceController.php:106
* @route '/api/mobile/v1/portal/attendance-policy'
*/
attendancePolicyForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: attendancePolicy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

attendancePolicy.form = attendancePolicyForm

/**
* @see \App\Http\Controllers\Hris\ScheduleController::isHoliday
* @see app/Http/Controllers/Hris/ScheduleController.php:468
* @route '/api/mobile/v1/portal/is-holiday'
*/
export const isHoliday = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: isHoliday.url(options),
    method: 'get',
})

isHoliday.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/portal/is-holiday',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\ScheduleController::isHoliday
* @see app/Http/Controllers/Hris/ScheduleController.php:468
* @route '/api/mobile/v1/portal/is-holiday'
*/
isHoliday.url = (options?: RouteQueryOptions) => {
    return isHoliday.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ScheduleController::isHoliday
* @see app/Http/Controllers/Hris/ScheduleController.php:468
* @route '/api/mobile/v1/portal/is-holiday'
*/
isHoliday.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: isHoliday.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\ScheduleController::isHoliday
* @see app/Http/Controllers/Hris/ScheduleController.php:468
* @route '/api/mobile/v1/portal/is-holiday'
*/
isHoliday.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: isHoliday.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\ScheduleController::isHoliday
* @see app/Http/Controllers/Hris/ScheduleController.php:468
* @route '/api/mobile/v1/portal/is-holiday'
*/
const isHolidayForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: isHoliday.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\ScheduleController::isHoliday
* @see app/Http/Controllers/Hris/ScheduleController.php:468
* @route '/api/mobile/v1/portal/is-holiday'
*/
isHolidayForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: isHoliday.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\ScheduleController::isHoliday
* @see app/Http/Controllers/Hris/ScheduleController.php:468
* @route '/api/mobile/v1/portal/is-holiday'
*/
isHolidayForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: isHoliday.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

isHoliday.form = isHolidayForm

const portal = {
    notifications: Object.assign(notifications, notifications),
    summary: Object.assign(summary, summary),
    attendanceRequests: Object.assign(attendanceRequests, attendanceRequests),
    backupAttendance: Object.assign(backupAttendance, backupAttendance),
    quotaEarlyLeave: Object.assign(quotaEarlyLeave, quotaEarlyLeave),
    pushDevices: Object.assign(pushDevices, pushDevices),
    schedules: Object.assign(schedules, schedules),
    companySavings: Object.assign(companySavings, companySavings),
    exitChecklist: Object.assign(exitChecklist, exitChecklist),
    businessTrips: Object.assign(businessTrips, businessTrips),
    reimbursements: Object.assign(reimbursements, reimbursements),
    announcements: Object.assign(announcements, announcements),
    surveys: Object.assign(surveys, surveys),
    assets: Object.assign(assets, assets),
    reprimands: Object.assign(reprimands, reprimands),
    approvals: Object.assign(approvals, approvals),
    performances: Object.assign(performances, performances),
    clientVisits: Object.assign(clientVisits, clientVisits),
    shiftChangeRequests: Object.assign(shiftChangeRequests, shiftChangeRequests),
    attendancePolicy: Object.assign(attendancePolicy, attendancePolicy),
    attendanceLocation: Object.assign(attendanceLocation, attendanceLocation),
    isHoliday: Object.assign(isHoliday, isHoliday),
}

export default portal