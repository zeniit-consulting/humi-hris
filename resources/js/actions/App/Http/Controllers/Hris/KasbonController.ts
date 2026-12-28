import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\KasbonController::index
* @see app/Http/Controllers/Hris/KasbonController.php:27
* @route '/hris/kasbons'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/kasbons',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\KasbonController::index
* @see app/Http/Controllers/Hris/KasbonController.php:27
* @route '/hris/kasbons'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\KasbonController::index
* @see app/Http/Controllers/Hris/KasbonController.php:27
* @route '/hris/kasbons'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::index
* @see app/Http/Controllers/Hris/KasbonController.php:27
* @route '/hris/kasbons'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::index
* @see app/Http/Controllers/Hris/KasbonController.php:27
* @route '/hris/kasbons'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::index
* @see app/Http/Controllers/Hris/KasbonController.php:27
* @route '/hris/kasbons'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::index
* @see app/Http/Controllers/Hris/KasbonController.php:27
* @route '/hris/kasbons'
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
* @see \App\Http\Controllers\Hris\KasbonController::updateSettings
* @see app/Http/Controllers/Hris/KasbonController.php:231
* @route '/hris/kasbons/settings'
*/
export const updateSettings = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateSettings.url(options),
    method: 'patch',
})

updateSettings.definition = {
    methods: ["patch"],
    url: '/hris/kasbons/settings',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\KasbonController::updateSettings
* @see app/Http/Controllers/Hris/KasbonController.php:231
* @route '/hris/kasbons/settings'
*/
updateSettings.url = (options?: RouteQueryOptions) => {
    return updateSettings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\KasbonController::updateSettings
* @see app/Http/Controllers/Hris/KasbonController.php:231
* @route '/hris/kasbons/settings'
*/
updateSettings.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateSettings.url(options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::updateSettings
* @see app/Http/Controllers/Hris/KasbonController.php:231
* @route '/hris/kasbons/settings'
*/
const updateSettingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::updateSettings
* @see app/Http/Controllers/Hris/KasbonController.php:231
* @route '/hris/kasbons/settings'
*/
updateSettingsForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateSettings.form = updateSettingsForm

/**
* @see \App\Http\Controllers\Hris\KasbonController::store
* @see app/Http/Controllers/Hris/KasbonController.php:109
* @route '/hris/kasbons'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/hris/kasbons',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\KasbonController::store
* @see app/Http/Controllers/Hris/KasbonController.php:109
* @route '/hris/kasbons'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\KasbonController::store
* @see app/Http/Controllers/Hris/KasbonController.php:109
* @route '/hris/kasbons'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::store
* @see app/Http/Controllers/Hris/KasbonController.php:109
* @route '/hris/kasbons'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::store
* @see app/Http/Controllers/Hris/KasbonController.php:109
* @route '/hris/kasbons'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Hris\KasbonController::approve
* @see app/Http/Controllers/Hris/KasbonController.php:265
* @route '/hris/kasbons/{employeeDeduction}/approve'
*/
export const approve = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve.url(args, options),
    method: 'post',
})

approve.definition = {
    methods: ["post"],
    url: '/hris/kasbons/{employeeDeduction}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\KasbonController::approve
* @see app/Http/Controllers/Hris/KasbonController.php:265
* @route '/hris/kasbons/{employeeDeduction}/approve'
*/
approve.url = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeDeduction: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeDeduction: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeDeduction: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeDeduction: typeof args.employeeDeduction === 'object'
        ? args.employeeDeduction.id
        : args.employeeDeduction,
    }

    return approve.definition.url
            .replace('{employeeDeduction}', parsedArgs.employeeDeduction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\KasbonController::approve
* @see app/Http/Controllers/Hris/KasbonController.php:265
* @route '/hris/kasbons/{employeeDeduction}/approve'
*/
approve.post = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::approve
* @see app/Http/Controllers/Hris/KasbonController.php:265
* @route '/hris/kasbons/{employeeDeduction}/approve'
*/
const approveForm = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::approve
* @see app/Http/Controllers/Hris/KasbonController.php:265
* @route '/hris/kasbons/{employeeDeduction}/approve'
*/
approveForm.post = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve.url(args, options),
    method: 'post',
})

approve.form = approveForm

/**
* @see \App\Http\Controllers\Hris\KasbonController::reject
* @see app/Http/Controllers/Hris/KasbonController.php:293
* @route '/hris/kasbons/{employeeDeduction}/reject'
*/
export const reject = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reject.url(args, options),
    method: 'post',
})

reject.definition = {
    methods: ["post"],
    url: '/hris/kasbons/{employeeDeduction}/reject',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\KasbonController::reject
* @see app/Http/Controllers/Hris/KasbonController.php:293
* @route '/hris/kasbons/{employeeDeduction}/reject'
*/
reject.url = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeDeduction: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeDeduction: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeDeduction: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeDeduction: typeof args.employeeDeduction === 'object'
        ? args.employeeDeduction.id
        : args.employeeDeduction,
    }

    return reject.definition.url
            .replace('{employeeDeduction}', parsedArgs.employeeDeduction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\KasbonController::reject
* @see app/Http/Controllers/Hris/KasbonController.php:293
* @route '/hris/kasbons/{employeeDeduction}/reject'
*/
reject.post = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reject.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::reject
* @see app/Http/Controllers/Hris/KasbonController.php:293
* @route '/hris/kasbons/{employeeDeduction}/reject'
*/
const rejectForm = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reject.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::reject
* @see app/Http/Controllers/Hris/KasbonController.php:293
* @route '/hris/kasbons/{employeeDeduction}/reject'
*/
rejectForm.post = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reject.url(args, options),
    method: 'post',
})

reject.form = rejectForm

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:171
* @route '/hris/kasbons/{employeeDeduction}'
*/
export const update = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/hris/kasbons/{employeeDeduction}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:171
* @route '/hris/kasbons/{employeeDeduction}'
*/
update.url = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeDeduction: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeDeduction: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeDeduction: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeDeduction: typeof args.employeeDeduction === 'object'
        ? args.employeeDeduction.id
        : args.employeeDeduction,
    }

    return update.definition.url
            .replace('{employeeDeduction}', parsedArgs.employeeDeduction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:171
* @route '/hris/kasbons/{employeeDeduction}'
*/
update.put = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:171
* @route '/hris/kasbons/{employeeDeduction}'
*/
const updateForm = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::update
* @see app/Http/Controllers/Hris/KasbonController.php:171
* @route '/hris/kasbons/{employeeDeduction}'
*/
updateForm.put = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\Hris\KasbonController::destroy
* @see app/Http/Controllers/Hris/KasbonController.php:325
* @route '/hris/kasbons/{employeeDeduction}'
*/
export const destroy = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/hris/kasbons/{employeeDeduction}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Hris\KasbonController::destroy
* @see app/Http/Controllers/Hris/KasbonController.php:325
* @route '/hris/kasbons/{employeeDeduction}'
*/
destroy.url = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employeeDeduction: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employeeDeduction: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employeeDeduction: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employeeDeduction: typeof args.employeeDeduction === 'object'
        ? args.employeeDeduction.id
        : args.employeeDeduction,
    }

    return destroy.definition.url
            .replace('{employeeDeduction}', parsedArgs.employeeDeduction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\KasbonController::destroy
* @see app/Http/Controllers/Hris/KasbonController.php:325
* @route '/hris/kasbons/{employeeDeduction}'
*/
destroy.delete = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::destroy
* @see app/Http/Controllers/Hris/KasbonController.php:325
* @route '/hris/kasbons/{employeeDeduction}'
*/
const destroyForm = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\KasbonController::destroy
* @see app/Http/Controllers/Hris/KasbonController.php:325
* @route '/hris/kasbons/{employeeDeduction}'
*/
destroyForm.delete = (args: { employeeDeduction: number | { id: number } } | [employeeDeduction: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const KasbonController = { index, updateSettings, store, approve, reject, update, destroy }

export default KasbonController