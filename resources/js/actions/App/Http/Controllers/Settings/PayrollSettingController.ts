import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::editOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:21
* @route '/settings/overtime'
*/
export const editOvertime = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: editOvertime.url(options),
    method: 'get',
})

editOvertime.definition = {
    methods: ["get","head"],
    url: '/settings/overtime',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::editOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:21
* @route '/settings/overtime'
*/
editOvertime.url = (options?: RouteQueryOptions) => {
    return editOvertime.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::editOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:21
* @route '/settings/overtime'
*/
editOvertime.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: editOvertime.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::editOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:21
* @route '/settings/overtime'
*/
editOvertime.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: editOvertime.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::editOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:21
* @route '/settings/overtime'
*/
const editOvertimeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editOvertime.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::editOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:21
* @route '/settings/overtime'
*/
editOvertimeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editOvertime.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::editOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:21
* @route '/settings/overtime'
*/
editOvertimeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editOvertime.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

editOvertime.form = editOvertimeForm

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::updateOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:33
* @route '/settings/overtime'
*/
export const updateOvertime = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateOvertime.url(options),
    method: 'patch',
})

updateOvertime.definition = {
    methods: ["patch"],
    url: '/settings/overtime',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::updateOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:33
* @route '/settings/overtime'
*/
updateOvertime.url = (options?: RouteQueryOptions) => {
    return updateOvertime.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::updateOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:33
* @route '/settings/overtime'
*/
updateOvertime.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateOvertime.url(options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::updateOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:33
* @route '/settings/overtime'
*/
const updateOvertimeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateOvertime.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::updateOvertime
* @see app/Http/Controllers/Settings/PayrollSettingController.php:33
* @route '/settings/overtime'
*/
updateOvertimeForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateOvertime.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateOvertime.form = updateOvertimeForm

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:16
* @route '/settings/payroll'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/settings/payroll',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:16
* @route '/settings/payroll'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:16
* @route '/settings/payroll'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:16
* @route '/settings/payroll'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:16
* @route '/settings/payroll'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:16
* @route '/settings/payroll'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:16
* @route '/settings/payroll'
*/
editForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::update
* @see app/Http/Controllers/Settings/PayrollSettingController.php:26
* @route '/settings/payroll'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/settings/payroll',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::update
* @see app/Http/Controllers/Settings/PayrollSettingController.php:26
* @route '/settings/payroll'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::update
* @see app/Http/Controllers/Settings/PayrollSettingController.php:26
* @route '/settings/payroll'
*/
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::update
* @see app/Http/Controllers/Settings/PayrollSettingController.php:26
* @route '/settings/payroll'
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
* @see \App\Http\Controllers\Settings\PayrollSettingController::update
* @see app/Http/Controllers/Settings/PayrollSettingController.php:26
* @route '/settings/payroll'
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

const PayrollSettingController = { editOvertime, updateOvertime, edit, update }

export default PayrollSettingController