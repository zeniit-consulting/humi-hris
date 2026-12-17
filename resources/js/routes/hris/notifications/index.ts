import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Hris\NotificationController::index
* @see app/Http/Controllers/Hris/NotificationController.php:20
* @route '/hris/notifications'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/hris/notifications',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\NotificationController::index
* @see app/Http/Controllers/Hris/NotificationController.php:20
* @route '/hris/notifications'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\NotificationController::index
* @see app/Http/Controllers/Hris/NotificationController.php:20
* @route '/hris/notifications'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::index
* @see app/Http/Controllers/Hris/NotificationController.php:20
* @route '/hris/notifications'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::index
* @see app/Http/Controllers/Hris/NotificationController.php:20
* @route '/hris/notifications'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::index
* @see app/Http/Controllers/Hris/NotificationController.php:20
* @route '/hris/notifications'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::index
* @see app/Http/Controllers/Hris/NotificationController.php:20
* @route '/hris/notifications'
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
* @see \App\Http\Controllers\Hris\NotificationController::sendCustom
* @see app/Http/Controllers/Hris/NotificationController.php:80
* @route '/hris/notifications/send-custom'
*/
export const sendCustom = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sendCustom.url(options),
    method: 'post',
})

sendCustom.definition = {
    methods: ["post"],
    url: '/hris/notifications/send-custom',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\NotificationController::sendCustom
* @see app/Http/Controllers/Hris/NotificationController.php:80
* @route '/hris/notifications/send-custom'
*/
sendCustom.url = (options?: RouteQueryOptions) => {
    return sendCustom.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\NotificationController::sendCustom
* @see app/Http/Controllers/Hris/NotificationController.php:80
* @route '/hris/notifications/send-custom'
*/
sendCustom.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sendCustom.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::sendCustom
* @see app/Http/Controllers/Hris/NotificationController.php:80
* @route '/hris/notifications/send-custom'
*/
const sendCustomForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sendCustom.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::sendCustom
* @see app/Http/Controllers/Hris/NotificationController.php:80
* @route '/hris/notifications/send-custom'
*/
sendCustomForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sendCustom.url(options),
    method: 'post',
})

sendCustom.form = sendCustomForm

/**
* @see \App\Http\Controllers\Hris\NotificationController::store
* @see app/Http/Controllers/Hris/NotificationController.php:108
* @route '/hris/notifications'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/hris/notifications',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hris\NotificationController::store
* @see app/Http/Controllers/Hris/NotificationController.php:108
* @route '/hris/notifications'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\NotificationController::store
* @see app/Http/Controllers/Hris/NotificationController.php:108
* @route '/hris/notifications'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::store
* @see app/Http/Controllers/Hris/NotificationController.php:108
* @route '/hris/notifications'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::store
* @see app/Http/Controllers/Hris/NotificationController.php:108
* @route '/hris/notifications'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Hris\NotificationController::update
* @see app/Http/Controllers/Hris/NotificationController.php:118
* @route '/hris/notifications/{notification}'
*/
export const update = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/hris/notifications/{notification}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Hris\NotificationController::update
* @see app/Http/Controllers/Hris/NotificationController.php:118
* @route '/hris/notifications/{notification}'
*/
update.url = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { notification: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { notification: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            notification: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        notification: typeof args.notification === 'object'
        ? args.notification.id
        : args.notification,
    }

    return update.definition.url
            .replace('{notification}', parsedArgs.notification.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\NotificationController::update
* @see app/Http/Controllers/Hris/NotificationController.php:118
* @route '/hris/notifications/{notification}'
*/
update.put = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::update
* @see app/Http/Controllers/Hris/NotificationController.php:118
* @route '/hris/notifications/{notification}'
*/
const updateForm = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::update
* @see app/Http/Controllers/Hris/NotificationController.php:118
* @route '/hris/notifications/{notification}'
*/
updateForm.put = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\Hris\NotificationController::download
* @see app/Http/Controllers/Hris/NotificationController.php:134
* @route '/hris/notifications/{notification}/download'
*/
export const download = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

download.definition = {
    methods: ["get","head"],
    url: '/hris/notifications/{notification}/download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hris\NotificationController::download
* @see app/Http/Controllers/Hris/NotificationController.php:134
* @route '/hris/notifications/{notification}/download'
*/
download.url = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { notification: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { notification: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            notification: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        notification: typeof args.notification === 'object'
        ? args.notification.id
        : args.notification,
    }

    return download.definition.url
            .replace('{notification}', parsedArgs.notification.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\NotificationController::download
* @see app/Http/Controllers/Hris/NotificationController.php:134
* @route '/hris/notifications/{notification}/download'
*/
download.get = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::download
* @see app/Http/Controllers/Hris/NotificationController.php:134
* @route '/hris/notifications/{notification}/download'
*/
download.head = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: download.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::download
* @see app/Http/Controllers/Hris/NotificationController.php:134
* @route '/hris/notifications/{notification}/download'
*/
const downloadForm = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::download
* @see app/Http/Controllers/Hris/NotificationController.php:134
* @route '/hris/notifications/{notification}/download'
*/
downloadForm.get = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::download
* @see app/Http/Controllers/Hris/NotificationController.php:134
* @route '/hris/notifications/{notification}/download'
*/
downloadForm.head = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: download.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

download.form = downloadForm

/**
* @see \App\Http\Controllers\Hris\NotificationController::destroy
* @see app/Http/Controllers/Hris/NotificationController.php:126
* @route '/hris/notifications/{notification}'
*/
export const destroy = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/hris/notifications/{notification}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Hris\NotificationController::destroy
* @see app/Http/Controllers/Hris/NotificationController.php:126
* @route '/hris/notifications/{notification}'
*/
destroy.url = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { notification: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { notification: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            notification: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        notification: typeof args.notification === 'object'
        ? args.notification.id
        : args.notification,
    }

    return destroy.definition.url
            .replace('{notification}', parsedArgs.notification.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hris\NotificationController::destroy
* @see app/Http/Controllers/Hris/NotificationController.php:126
* @route '/hris/notifications/{notification}'
*/
destroy.delete = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::destroy
* @see app/Http/Controllers/Hris/NotificationController.php:126
* @route '/hris/notifications/{notification}'
*/
const destroyForm = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hris\NotificationController::destroy
* @see app/Http/Controllers/Hris/NotificationController.php:126
* @route '/hris/notifications/{notification}'
*/
destroyForm.delete = (args: { notification: number | { id: number } } | [notification: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const notifications = {
    index: Object.assign(index, index),
    sendCustom: Object.assign(sendCustom, sendCustom),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    download: Object.assign(download, download),
    destroy: Object.assign(destroy, destroy),
}

export default notifications