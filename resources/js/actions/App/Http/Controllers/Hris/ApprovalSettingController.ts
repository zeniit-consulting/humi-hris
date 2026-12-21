import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::index
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:20
* @route '/hris/approval-settings'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/approval-settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::index
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:20
* @route '/hris/approval-settings'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::index
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:20
* @route '/hris/approval-settings'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::index
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:20
* @route '/hris/approval-settings'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::index
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:20
* @route '/hris/approval-settings'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::index
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:20
* @route '/hris/approval-settings'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::index
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:20
* @route '/hris/approval-settings'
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
* @see \App\Http\Controllers\Hris\ApprovalSettingController::storeDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
export const storeDelegation = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeDelegation.url(options),
    method: 'post',
})

storeDelegation.definition = {
    methods: ["post"],
    url: '/hris/approval-settings/delegations',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::storeDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
storeDelegation.url = (options?: RouteQueryOptions) => {
    return storeDelegation.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::storeDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
storeDelegation.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeDelegation.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::storeDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
const storeDelegationForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeDelegation.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::storeDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:132
* @route '/hris/approval-settings/delegations'
*/
storeDelegationForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeDelegation.url(options),
    method: 'post',
})

storeDelegation.form = storeDelegationForm

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggleDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
export const toggleDelegation = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggleDelegation.url(args, options),
    method: 'patch',
})

toggleDelegation.definition = {
    methods: ["patch"],
    url: '/hris/approval-settings/delegations/{delegation}/toggle',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggleDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
toggleDelegation.url = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return toggleDelegation.definition.url
            .replace('{delegation}', parsedArgs.delegation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggleDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
toggleDelegation.patch = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: toggleDelegation.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggleDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
const toggleDelegationForm = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleDelegation.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::toggleDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:160
* @route '/hris/approval-settings/delegations/{delegation}/toggle'
*/
toggleDelegationForm.patch = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleDelegation.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

toggleDelegation.form = toggleDelegationForm

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroyDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
export const destroyDelegation = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyDelegation.url(args, options),
    method: 'delete',
})

destroyDelegation.definition = {
    methods: ["delete"],
    url: '/hris/approval-settings/delegations/{delegation}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroyDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
destroyDelegation.url = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return destroyDelegation.definition.url
            .replace('{delegation}', parsedArgs.delegation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroyDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
destroyDelegation.delete = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyDelegation.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroyDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
const destroyDelegationForm = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyDelegation.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::destroyDelegation
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:170
* @route '/hris/approval-settings/delegations/{delegation}'
*/
destroyDelegationForm.delete = (args: { delegation: number | { id: number } } | [delegation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyDelegation.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyDelegation.form = destroyDelegationForm

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::escalateNow
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:180
* @route '/hris/approval-settings/escalate-now'
*/
export const escalateNow = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: escalateNow.url(options),
    method: 'post',
})

escalateNow.definition = {
    methods: ["post"],
    url: '/hris/approval-settings/escalate-now',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::escalateNow
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:180
* @route '/hris/approval-settings/escalate-now'
*/
escalateNow.url = (options?: RouteQueryOptions) => {
    return escalateNow.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::escalateNow
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:180
* @route '/hris/approval-settings/escalate-now'
*/
escalateNow.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: escalateNow.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::escalateNow
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:180
* @route '/hris/approval-settings/escalate-now'
*/
const escalateNowForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: escalateNow.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::escalateNow
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:180
* @route '/hris/approval-settings/escalate-now'
*/
escalateNowForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: escalateNow.url(options),
    method: 'post',
})

escalateNow.form = escalateNowForm

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::sync
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:122
* @route '/hris/approval-settings/{type}/sync-approvers'
*/
export const sync = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(args, options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/hris/approval-settings/{type}/sync-approvers',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::sync
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:122
* @route '/hris/approval-settings/{type}/sync-approvers'
*/
sync.url = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { type: args }
    }

    if (Array.isArray(args)) {
        args = {
            type: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
    }

    return sync.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::sync
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:122
* @route '/hris/approval-settings/{type}/sync-approvers'
*/
sync.post = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::sync
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:122
* @route '/hris/approval-settings/{type}/sync-approvers'
*/
const syncForm = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::sync
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:122
* @route '/hris/approval-settings/{type}/sync-approvers'
*/
syncForm.post = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(args, options),
    method: 'post',
})

sync.form = syncForm

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::update
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:106
* @route '/hris/approval-settings/{type}'
*/
export const update = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/hris/approval-settings/{type}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::update
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:106
* @route '/hris/approval-settings/{type}'
*/
update.url = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { type: args }
    }

    if (Array.isArray(args)) {
        args = {
            type: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
    }

    return update.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::update
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:106
* @route '/hris/approval-settings/{type}'
*/
update.put = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::update
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:106
* @route '/hris/approval-settings/{type}'
*/
const updateForm = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\ApprovalSettingController::update
* @see app/Http/Controllers/Hris/ApprovalSettingController.php:106
* @route '/hris/approval-settings/{type}'
*/
updateForm.put = (args: { type: string | number } | [type: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const ApprovalSettingController = { index, storeDelegation, toggleDelegation, destroyDelegation, escalateNow, sync, update }

export default ApprovalSettingController