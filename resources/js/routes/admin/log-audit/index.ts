import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::index
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:14
* @route '/admin/log-audit'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/log-audit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::index
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:14
* @route '/admin/log-audit'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::index
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:14
* @route '/admin/log-audit'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::index
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:14
* @route '/admin/log-audit'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::index
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:14
* @route '/admin/log-audit'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::index
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:14
* @route '/admin/log-audit'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::index
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:14
* @route '/admin/log-audit'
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
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::destroy
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:108
* @route '/admin/log-audit/{errorAuditLog}'
*/
export const destroy = (args: { errorAuditLog: number | { id: number } } | [errorAuditLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/log-audit/{errorAuditLog}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::destroy
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:108
* @route '/admin/log-audit/{errorAuditLog}'
*/
destroy.url = (args: { errorAuditLog: number | { id: number } } | [errorAuditLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { errorAuditLog: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { errorAuditLog: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            errorAuditLog: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        errorAuditLog: typeof args.errorAuditLog === 'object'
        ? args.errorAuditLog.id
        : args.errorAuditLog,
    }

    return destroy.definition.url
            .replace('{errorAuditLog}', parsedArgs.errorAuditLog.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::destroy
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:108
* @route '/admin/log-audit/{errorAuditLog}'
*/
destroy.delete = (args: { errorAuditLog: number | { id: number } } | [errorAuditLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::destroy
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:108
* @route '/admin/log-audit/{errorAuditLog}'
*/
const destroyForm = (args: { errorAuditLog: number | { id: number } } | [errorAuditLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\ErrorAuditLogController::destroy
* @see app/Http/Controllers/Admin/ErrorAuditLogController.php:108
* @route '/admin/log-audit/{errorAuditLog}'
*/
destroyForm.delete = (args: { errorAuditLog: number | { id: number } } | [errorAuditLog: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const logAudit = {
    index: Object.assign(index, index),
    destroy: Object.assign(destroy, destroy),
}

export default logAudit