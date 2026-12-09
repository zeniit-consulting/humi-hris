import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:1057
* @route '/hris/attendances/work-hour-quota'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/hris/attendances/work-hour-quota',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:1057
* @route '/hris/attendances/work-hour-quota'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:1057
* @route '/hris/attendances/work-hour-quota'
*/
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:1057
* @route '/hris/attendances/work-hour-quota'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:1057
* @route '/hris/attendances/work-hour-quota'
*/
updateForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const workHourQuota = {
    update: Object.assign(update, update),
}

export default workHourQuota