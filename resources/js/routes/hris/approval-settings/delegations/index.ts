import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::store
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/hris/approval-settings/delegations',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::store
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::store
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::store
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::store
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggle
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
export const toggle = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggle.url(args, options),
    method: 'patch',
})

toggle.definition = {
    methods: ["patch"],
    url: '/hris/approval-settings/delegations/{delegation}/toggle',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggle
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
toggle.url = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { delegation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { delegation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            delegation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        delegation: typeof args.delegation === 'object'
        ? args.delegation.id
        : args.delegation,
    }

    return toggle.definition.url
            .replace('{delegation}', parsedArgs.delegation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggle
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
toggle.patch = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggle.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggle
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
const toggleForm = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggle.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggle
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
toggleForm.patch = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggle.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

toggle.form = toggleForm

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroy
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
export const destroy = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/hris/approval-settings/delegations/{delegation}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroy
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
destroy.url = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { delegation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { delegation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            delegation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        delegation: typeof args.delegation === 'object'
        ? args.delegation.id
        : args.delegation,
    }

    return destroy.definition.url
            .replace('{delegation}', parsedArgs.delegation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroy
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
destroy.delete = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroy
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
const destroyForm = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroy
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
destroyForm.delete = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const delegations = {
    store: Object.assign(store, store),
    toggle: Object.assign(toggle, toggle),
    destroy: Object.assign(destroy, destroy),
}

export default delegations