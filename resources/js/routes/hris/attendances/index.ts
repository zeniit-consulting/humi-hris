import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
import monthly from './monthly'
import workHourQuota from './work-hour-quota'
import photo from './photo'
import schedules from './schedules'
/**
* @see \App\Http\Controllers\Hris\AttendanceController::index
* @see app/Http/Controllers/Hris/AttendanceController.php:35
* @route '/hris/attendances'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/attendances',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\AttendanceController::index
* @see app/Http/Controllers/Hris/AttendanceController.php:35
* @route '/hris/attendances'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\AttendanceController::index
* @see app/Http/Controllers/Hris/AttendanceController.php:35
* @route '/hris/attendances'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::index
* @see app/Http/Controllers/Hris/AttendanceController.php:35
* @route '/hris/attendances'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::index
* @see app/Http/Controllers/Hris/AttendanceController.php:35
* @route '/hris/attendances'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::index
* @see app/Http/Controllers/Hris/AttendanceController.php:35
* @route '/hris/attendances'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::index
* @see app/Http/Controllers/Hris/AttendanceController.php:35
* @route '/hris/attendances'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Hris\AttendanceController::exportMethod
* @see app/Http/Controllers/Hris/AttendanceController.php:878
* @route '/hris/attendances/export'
*/
export const exportMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

exportMethod.definition = {
    methods: ["get","head"],
    url: '/hris/attendances/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\AttendanceController::exportMethod
* @see app/Http/Controllers/Hris/AttendanceController.php:878
* @route '/hris/attendances/export'
*/
exportMethod.url = (options?: RouteQueryOptions) => {
    return exportMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\AttendanceController::exportMethod
* @see app/Http/Controllers/Hris/AttendanceController.php:878
* @route '/hris/attendances/export'
*/
exportMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::exportMethod
* @see app/Http/Controllers/Hris/AttendanceController.php:878
* @route '/hris/attendances/export'
*/
exportMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::exportMethod
* @see app/Http/Controllers/Hris/AttendanceController.php:878
* @route '/hris/attendances/export'
*/
const exportMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::exportMethod
* @see app/Http/Controllers/Hris/AttendanceController.php:878
* @route '/hris/attendances/export'
*/
exportMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::exportMethod
* @see app/Http/Controllers/Hris/AttendanceController.php:878
* @route '/hris/attendances/export'
*/
exportMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportMethod.form = exportMethodForm

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncMissingCheckouts
* @see app/Http/Controllers/Hris/AttendanceController.php:666
* @route '/hris/attendances/sync-missing-checkouts'
*/
export const syncMissingCheckouts = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: syncMissingCheckouts.url(options),
    method: 'post',
})

syncMissingCheckouts.definition = {
    methods: ["post"],
    url: '/hris/attendances/sync-missing-checkouts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncMissingCheckouts
* @see app/Http/Controllers/Hris/AttendanceController.php:666
* @route '/hris/attendances/sync-missing-checkouts'
*/
syncMissingCheckouts.url = (options?: RouteQueryOptions) => {
    return syncMissingCheckouts.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncMissingCheckouts
* @see app/Http/Controllers/Hris/AttendanceController.php:666
* @route '/hris/attendances/sync-missing-checkouts'
*/
syncMissingCheckouts.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: syncMissingCheckouts.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncMissingCheckouts
* @see app/Http/Controllers/Hris/AttendanceController.php:666
* @route '/hris/attendances/sync-missing-checkouts'
*/
const syncMissingCheckoutsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: syncMissingCheckouts.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncMissingCheckouts
* @see app/Http/Controllers/Hris/AttendanceController.php:666
* @route '/hris/attendances/sync-missing-checkouts'
*/
syncMissingCheckoutsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: syncMissingCheckouts.url(options),
    method: 'post',
})

syncMissingCheckouts.form = syncMissingCheckoutsForm

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncLateness
* @see app/Http/Controllers/Hris/AttendanceController.php:674
* @route '/hris/attendances/sync-lateness'
*/
export const syncLateness = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: syncLateness.url(options),
    method: 'post',
})

syncLateness.definition = {
    methods: ["post"],
    url: '/hris/attendances/sync-lateness',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncLateness
* @see app/Http/Controllers/Hris/AttendanceController.php:674
* @route '/hris/attendances/sync-lateness'
*/
syncLateness.url = (options?: RouteQueryOptions) => {
    return syncLateness.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncLateness
* @see app/Http/Controllers/Hris/AttendanceController.php:674
* @route '/hris/attendances/sync-lateness'
*/
syncLateness.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: syncLateness.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncLateness
* @see app/Http/Controllers/Hris/AttendanceController.php:674
* @route '/hris/attendances/sync-lateness'
*/
const syncLatenessForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: syncLateness.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::syncLateness
* @see app/Http/Controllers/Hris/AttendanceController.php:674
* @route '/hris/attendances/sync-lateness'
*/
syncLatenessForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: syncLateness.url(options),
    method: 'post',
})

syncLateness.form = syncLatenessForm

/**
* @see \App\Http\Controllers\Hris\AttendanceController::store
* @see app/Http/Controllers/Hris/AttendanceController.php:716
* @route '/hris/attendances'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/hris/attendances',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\AttendanceController::store
* @see app/Http/Controllers/Hris/AttendanceController.php:716
* @route '/hris/attendances'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\AttendanceController::store
* @see app/Http/Controllers/Hris/AttendanceController.php:716
* @route '/hris/attendances'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::store
* @see app/Http/Controllers/Hris/AttendanceController.php:716
* @route '/hris/attendances'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::store
* @see app/Http/Controllers/Hris/AttendanceController.php:716
* @route '/hris/attendances'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:758
* @route '/hris/attendances/{employeeAttendance}'
*/
export const update = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/hris/attendances/{employeeAttendance}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:758
* @route '/hris/attendances/{employeeAttendance}'
*/
update.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return update.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:758
* @route '/hris/attendances/{employeeAttendance}'
*/
update.put = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:758
* @route '/hris/attendances/{employeeAttendance}'
*/
const updateForm = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::update
* @see app/Http/Controllers/Hris/AttendanceController.php:758
* @route '/hris/attendances/{employeeAttendance}'
*/
updateForm.put = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Hris\AttendanceController::destroy
* @see app/Http/Controllers/Hris/AttendanceController.php:868
* @route '/hris/attendances/{employeeAttendance}'
*/
export const destroy = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/hris/attendances/{employeeAttendance}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Hris\AttendanceController::destroy
* @see app/Http/Controllers/Hris/AttendanceController.php:868
* @route '/hris/attendances/{employeeAttendance}'
*/
destroy.url = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeAttendance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeAttendance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeAttendance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeAttendance: typeof args.employeeAttendance === 'object'
        ? args.employeeAttendance.id
        : args.employeeAttendance,
    }

    return destroy.definition.url
            .replace('{employeeAttendance}', parsedArgs.employeeAttendance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\AttendanceController::destroy
* @see app/Http/Controllers/Hris/AttendanceController.php:868
* @route '/hris/attendances/{employeeAttendance}'
*/
destroy.delete = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::destroy
* @see app/Http/Controllers/Hris/AttendanceController.php:868
* @route '/hris/attendances/{employeeAttendance}'
*/
const destroyForm = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\AttendanceController::destroy
* @see app/Http/Controllers/Hris/AttendanceController.php:868
* @route '/hris/attendances/{employeeAttendance}'
*/
destroyForm.delete = (args: { employeeAttendance: number | { id: number } } | [employeeAttendance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const attendances = {
    index: Object.assign(index, index),
    export: Object.assign(exportMethod, exportMethod),
    monthly: Object.assign(monthly, monthly),
    syncMissingCheckouts: Object.assign(syncMissingCheckouts, syncMissingCheckouts),
    syncLateness: Object.assign(syncLateness, syncLateness),
    workHourQuota: Object.assign(workHourQuota, workHourQuota),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    photo: Object.assign(photo, photo),
    destroy: Object.assign(destroy, destroy),
    schedules: Object.assign(schedules, schedules),
}

export default attendances