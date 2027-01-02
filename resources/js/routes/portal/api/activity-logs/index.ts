import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::index
* @see app/Http/Controllers/Api/PortalActivityLogController.php:19
* @route '/portal/api/activity-logs'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/portal/api/activity-logs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::index
* @see app/Http/Controllers/Api/PortalActivityLogController.php:19
* @route '/portal/api/activity-logs'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::index
* @see app/Http/Controllers/Api/PortalActivityLogController.php:19
* @route '/portal/api/activity-logs'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::index
* @see app/Http/Controllers/Api/PortalActivityLogController.php:19
* @route '/portal/api/activity-logs'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::index
* @see app/Http/Controllers/Api/PortalActivityLogController.php:19
* @route '/portal/api/activity-logs'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::index
* @see app/Http/Controllers/Api/PortalActivityLogController.php:19
* @route '/portal/api/activity-logs'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::index
* @see app/Http/Controllers/Api/PortalActivityLogController.php:19
* @route '/portal/api/activity-logs'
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
* @see \App\Http\Controllers\Api\PortalActivityLogController::store
* @see app/Http/Controllers/Api/PortalActivityLogController.php:77
* @route '/portal/api/activity-logs'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/portal/api/activity-logs',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::store
* @see app/Http/Controllers/Api/PortalActivityLogController.php:77
* @route '/portal/api/activity-logs'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::store
* @see app/Http/Controllers/Api/PortalActivityLogController.php:77
* @route '/portal/api/activity-logs'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::store
* @see app/Http/Controllers/Api/PortalActivityLogController.php:77
* @route '/portal/api/activity-logs'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::store
* @see app/Http/Controllers/Api/PortalActivityLogController.php:77
* @route '/portal/api/activity-logs'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::update
* @see app/Http/Controllers/Api/PortalActivityLogController.php:99
* @route '/portal/api/activity-logs/{activityLog}'
*/
export const update = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/portal/api/activity-logs/{activityLog}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::update
* @see app/Http/Controllers/Api/PortalActivityLogController.php:99
* @route '/portal/api/activity-logs/{activityLog}'
*/
update.url = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { activityLog: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { activityLog: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            activityLog: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        activityLog: typeof args.activityLog === 'object'
        ? args.activityLog.id
        : args.activityLog,
    }

    return update.definition.url
            .replace('{activityLog}', parsedArgs.activityLog.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::update
* @see app/Http/Controllers/Api/PortalActivityLogController.php:99
* @route '/portal/api/activity-logs/{activityLog}'
*/
update.put = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::update
* @see app/Http/Controllers/Api/PortalActivityLogController.php:99
* @route '/portal/api/activity-logs/{activityLog}'
*/
const updateForm = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::update
* @see app/Http/Controllers/Api/PortalActivityLogController.php:99
* @route '/portal/api/activity-logs/{activityLog}'
*/
updateForm.put = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\Api\PortalActivityLogController::destroy
* @see app/Http/Controllers/Api/PortalActivityLogController.php:123
* @route '/portal/api/activity-logs/{activityLog}'
*/
export const destroy = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/portal/api/activity-logs/{activityLog}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::destroy
* @see app/Http/Controllers/Api/PortalActivityLogController.php:123
* @route '/portal/api/activity-logs/{activityLog}'
*/
destroy.url = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { activityLog: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { activityLog: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            activityLog: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        activityLog: typeof args.activityLog === 'object'
        ? args.activityLog.id
        : args.activityLog,
    }

    return destroy.definition.url
            .replace('{activityLog}', parsedArgs.activityLog.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::destroy
* @see app/Http/Controllers/Api/PortalActivityLogController.php:123
* @route '/portal/api/activity-logs/{activityLog}'
*/
destroy.delete = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::destroy
* @see app/Http/Controllers/Api/PortalActivityLogController.php:123
* @route '/portal/api/activity-logs/{activityLog}'
*/
const destroyForm = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PortalActivityLogController::destroy
* @see app/Http/Controllers/Api/PortalActivityLogController.php:123
* @route '/portal/api/activity-logs/{activityLog}'
*/
destroyForm.delete = (args: { activityLog: string | number | { id: string | number } } | [activityLog: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const activityLogs = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
}

export default activityLogs