import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:22
* @route '/settings/overtime'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/settings/overtime',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:22
* @route '/settings/overtime'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:22
* @route '/settings/overtime'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:22
* @route '/settings/overtime'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:22
* @route '/settings/overtime'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:22
* @route '/settings/overtime'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::edit
* @see app/Http/Controllers/Settings/PayrollSettingController.php:22
* @route '/settings/overtime'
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
* @see app/Http/Controllers/Settings/PayrollSettingController.php:34
* @route '/settings/overtime'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/settings/overtime',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::update
* @see app/Http/Controllers/Settings/PayrollSettingController.php:34
* @route '/settings/overtime'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::update
* @see app/Http/Controllers/Settings/PayrollSettingController.php:34
* @route '/settings/overtime'
*/
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Settings\PayrollSettingController::update
* @see app/Http/Controllers/Settings/PayrollSettingController.php:34
* @route '/settings/overtime'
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
* @see app/Http/Controllers/Settings/PayrollSettingController.php:34
* @route '/settings/overtime'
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

const overtime = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
}

export default overtime